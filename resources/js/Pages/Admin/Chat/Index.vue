<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * The operator's screen of alveby/atrium-chat: the conversations of the
 * site picked in the header, one open beside them, and the answer field.
 * It asks for news every few seconds; while it does, the site's widget
 * says someone is online. With a WebSocket server (Reverb, Pusher) the
 * socket says when there is news and asking slows down to keep the
 * operator online. The module's strings come in `t`.
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import { ajaxHeaders, responseErrorMessage } from '@atrium/Support/csrf'

const props = defineProps({
    t: { type: Object, required: true },
    canAnswer: { type: Boolean, default: false },
    feed: { type: Object, required: true },
    socket: { type: String, default: null },
})

const page = usePage()
const locale = computed(() => String(page.props.locale || 'en').replace('_', '-'))

const FILTERS = ['waiting', 'mine', 'open', 'closed']

const filter = ref(props.feed.filter)
const counts = ref(props.feed.counts)
const conversations = ref(props.feed.conversations)
const current = ref(props.feed.conversation)
const messages = ref(props.feed.messages)
const body = ref('')
const sending = ref(false)
const error = ref('')
const alerts = ref(typeof Notification !== 'undefined' && Notification.permission === 'granted')
const log = ref(null)
let timer = null
let socket = null
let live = false
let retries = 0
let leaving = false
let lastWaiting = props.feed.counts.waiting

const title = computed(() => (counts.value.waiting ? `(${counts.value.waiting}) ` : '') + props.t.title)
const lastId = computed(() => messages.value.length ? messages.value[messages.value.length - 1].id : 0)

function stateLabel(item) {
    if (item.status === 'closed') return props.t.states.closed
    return item.handler === 'operator' ? props.t.states.operator.replace(':name', item.operator || '') : props.t.states.waiting
}

function stateIcon(item) {
    if (item.status === 'closed') return '✓'
    return item.handler === 'operator' ? '●' : '⏳'
}

function author(message) {
    if (message.author === 'visitor') return current.value?.label
    if (message.author === 'operator') return message.name || props.t.operator
    return ''
}

// An operator's answer written in Telegram or Slack says so.
function via(message) {
    return message.author === 'operator' ? props.t.via?.[message.source] || '' : ''
}

function time(iso) {
    return iso ? new Date(iso).toLocaleString(locale.value, { dateStyle: 'short', timeStyle: 'short' }) : ''
}

function parts(text) {
    return String(text).split(/(https?:\/\/[^\s<>"]+)/g).map((part, index) => ({ link: index % 2 === 1, text: part }))
}

function scrollDown() {
    nextTick(() => { if (log.value) log.value.scrollTop = log.value.scrollHeight })
}

async function refresh(reset = false) {
    const query = { filter: filter.value }
    if (current.value) {
        query.conversation = current.value.uuid
        query.after = reset ? 0 : lastId.value
    }

    const response = await fetch(route('admin.chat.feed', query), { headers: ajaxHeaders() }).catch(() => null)
    if (!response || !response.ok) return

    const data = await response.json()
    counts.value = data.counts
    conversations.value = data.conversations
    if (data.conversation) {
        current.value = data.conversation
        const known = new Set(messages.value.map((message) => message.id))
        const fresh = data.messages.filter((message) => !known.has(message.id))
        if (reset) messages.value = data.messages
        else if (fresh.length) messages.value = [...messages.value, ...fresh]
        if (reset || fresh.length) scrollDown()
    }

    if (data.counts.waiting > lastWaiting) notify()
    lastWaiting = data.counts.waiting
}

function schedule() {
    clearTimeout(timer)
    // Hidden, it still asks now and then: the operator stays online.
    const wait = live || document.hidden ? 30000 : (current.value ? 3000 : 5000)
    timer = setTimeout(async () => {
        await refresh()
        schedule()
    }, wait)
}

// The Pusher protocol, as Reverb speaks it too: the panel signs the site's
// channel for the socket, and each event on it means "ask now".
function connect() {
    if (!props.socket || socket || leaving || typeof WebSocket === 'undefined') return
    const ws = (socket = new WebSocket(props.socket))
    const say = (event, data) => ws.send(JSON.stringify({ event, data }))
    ws.onmessage = async (frame) => {
        let message
        try {
            message = JSON.parse(frame.data)
        } catch {
            return
        }
        if (message.event === 'pusher:connection_established') {
            const response = await fetch(route('admin.chat.socket'), {
                method: 'POST',
                headers: ajaxHeaders({ 'Content-Type': 'application/json' }),
                body: JSON.stringify({ socket_id: JSON.parse(message.data).socket_id }),
            }).catch(() => null)
            if (!response || !response.ok) return ws.close()
            const auth = await response.json()
            say('pusher:subscribe', { channel: auth.channel, auth: auth.auth })
        } else if (message.event === 'pusher_internal:subscription_succeeded') {
            live = true
            retries = 0
            schedule()
        } else if (message.event === 'pusher:ping') {
            say('pusher:pong', {})
        } else if (message.event === 'message') {
            refresh()
        }
    }
    ws.onclose = () => {
        socket = null
        live = false
        if (leaving) return
        schedule()
        setTimeout(connect, Math.min(60000, 2000 * 2 ** retries++))
    }
}

function choose(item) {
    current.value = item
    messages.value = []
    error.value = ''
    refresh(true)
    schedule()
}

function setFilter(name) {
    filter.value = name
    refresh()
}

async function act(action, confirmText) {
    if (confirmText && !window.confirm(confirmText)) return
    error.value = ''
    const response = await fetch(route(`admin.chat.${action}`, current.value.uuid), {
        method: 'POST',
        headers: ajaxHeaders({ 'Content-Type': 'application/json' }),
        body: '{}',
    }).catch(() => null)
    if (!response || !response.ok) {
        error.value = response ? await responseErrorMessage(response, props.t.failed) : props.t.failed
        return
    }
    await refresh()
}

async function reply() {
    const text = body.value.trim()
    if (!text || sending.value) return
    sending.value = true
    error.value = ''
    try {
        const response = await fetch(route('admin.chat.reply', current.value.uuid), {
            method: 'POST',
            headers: ajaxHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ body: text }),
        })
        if (!response.ok) {
            error.value = await responseErrorMessage(response, props.t.failed)
            return
        }
        body.value = ''
        await refresh()
    } catch {
        error.value = props.t.failed
    } finally {
        sending.value = false
    }
}

function onKey(event) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault()
        reply()
    }
}

async function enableAlerts() {
    if (typeof Notification === 'undefined') return
    alerts.value = (await Notification.requestPermission()) === 'granted'
}

function notify() {
    if (!alerts.value) return
    try {
        const audio = new (window.AudioContext || window.webkitAudioContext)()
        const tone = audio.createOscillator()
        tone.frequency.value = 880
        tone.connect(audio.destination)
        tone.start()
        tone.stop(audio.currentTime + 0.15)
    } catch { /* no sound: the notification still shows */ }
    new Notification(props.t.alert_title, { body: props.t.alert_body })
}

function onVisibility() {
    if (!document.hidden) refresh()
    schedule()
}

onMounted(() => {
    scrollDown()
    schedule()
    connect()
    document.addEventListener('visibilitychange', onVisibility)
})

onBeforeUnmount(() => {
    leaving = true
    socket?.close()
    clearTimeout(timer)
    document.removeEventListener('visibilitychange', onVisibility)
})

const field = 'block w-full rounded-md border border-field bg-surface text-fg text-sm px-3 py-2 focus:outline-none focus:ring-2 focus:ring-focus'
</script>

<template>
    <Head :title="title" />
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-fg">{{ t.title }}</h1>
            <p class="mt-1 text-sm text-muted">{{ t.subtitle }}</p>
        </div>
        <button
            v-if="!alerts"
            type="button"
            class="px-3 py-1.5 rounded-md text-sm font-medium border bg-surface text-fg border-field hover:bg-hover"
            dusk="chat-alerts"
            @click="enableAlerts"
        >🔔 {{ t.alerts }}</button>
        <p v-else class="text-sm text-muted" dusk="chat-alerts-on">🔔 {{ t.alerts_on }}</p>
    </div>

    <nav class="mb-4 flex flex-wrap gap-2" :aria-label="t.filter">
        <button
            v-for="name in FILTERS"
            :key="name"
            type="button"
            class="px-3 py-1.5 rounded-md text-sm font-medium border"
            :class="filter === name ? 'bg-accent text-on-accent border-accent' : 'bg-surface text-fg border-field hover:bg-hover'"
            :aria-pressed="filter === name"
            :dusk="`chat-filter-${name}`"
            @click="setFilter(name)"
        >{{ t.filters[name] }}<span v-if="counts[name] !== undefined"> ({{ counts[name] }})</span></button>
    </nav>

    <div class="grid gap-4 lg:grid-cols-[22rem_1fr]">
        <section class="bg-surface rounded-lg shadow" :aria-label="t.list">
            <p v-if="!conversations.length" class="p-4 text-sm text-muted" dusk="chat-empty">{{ t.empty }}</p>
            <ul v-else class="divide-y divide-line" dusk="chat-list">
                <li v-for="item in conversations" :key="item.uuid">
                    <button
                        type="button"
                        class="w-full text-left p-3 hover:bg-hover focus:outline-none focus:ring-2 focus:ring-focus"
                        :class="current?.uuid === item.uuid ? 'bg-hover' : ''"
                        :aria-current="current?.uuid === item.uuid ? 'true' : undefined"
                        :dusk="`chat-item-${item.uuid}`"
                        @click="choose(item)"
                    >
                        <span class="flex items-center justify-between gap-2">
                            <span class="text-sm text-fg" :class="item.unread ? 'font-bold' : 'font-medium'">
                                {{ item.label }}<span v-if="item.unread"> · {{ t.unread }}</span>
                            </span>
                            <span class="text-xs text-muted">{{ time(item.at) }}</span>
                        </span>
                        <span class="block text-xs text-muted mt-0.5"><span aria-hidden="true">{{ stateIcon(item) }}</span> {{ stateLabel(item) }}</span>
                        <span class="block text-sm text-fg mt-1 truncate">{{ item.last }}</span>
                    </button>
                </li>
            </ul>
        </section>

        <section class="bg-surface rounded-lg shadow flex flex-col min-h-[28rem]" :aria-label="t.conversation">
            <p v-if="!current" class="p-6 text-sm text-muted" dusk="chat-choose">{{ t.choose }}</p>
            <template v-else>
                <header class="p-4 border-b border-line flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-fg" dusk="chat-current">{{ current.label }}</h2>
                        <p class="text-sm text-muted" dusk="chat-state"><span aria-hidden="true">{{ stateIcon(current) }}</span> {{ stateLabel(current) }}</p>
                        <dl class="mt-1 text-xs text-muted grid grid-cols-[auto_1fr] gap-x-2">
                            <template v-if="current.contact"><dt>{{ t.contact }}</dt><dd class="text-fg" dusk="chat-contact">{{ current.contact }}</dd></template>
                            <template v-if="current.page"><dt>{{ t.page }}</dt><dd><a :href="current.page" target="_blank" rel="noopener noreferrer" class="text-accent underline break-all">{{ current.page }}</a></dd></template>
                            <template v-if="current.locale"><dt>{{ t.language }}</dt><dd class="text-fg">{{ current.locale }}</dd></template>
                        </dl>
                    </div>
                    <div v-if="canAnswer && current.status === 'open'" class="flex flex-wrap gap-2">
                        <button v-if="current.handler !== 'operator'" type="button" class="px-3 py-1.5 rounded-md text-sm font-medium bg-accent text-on-accent" dusk="chat-take" @click="act('take')">{{ t.take }}</button>
                        <button type="button" class="px-3 py-1.5 rounded-md text-sm font-medium border bg-surface text-fg border-field hover:bg-hover" dusk="chat-close" @click="act('close', t.close_confirm)">{{ t.close }}</button>
                        <button type="button" class="px-3 py-1.5 rounded-md text-sm font-medium border bg-surface text-danger border-field hover:bg-hover" dusk="chat-block" @click="act('block', t.block_confirm)">{{ t.block }}</button>
                    </div>
                </header>

                <ol ref="log" class="flex-1 overflow-y-auto p-4 space-y-3 max-h-[32rem]" aria-live="polite" dusk="chat-messages">
                    <li
                        v-for="message in messages"
                        :key="message.id"
                        :class="message.author === 'system' ? 'text-center text-sm italic text-muted' : (message.author === 'visitor' ? 'mr-12' : 'ml-12 text-right')"
                    >
                        <p v-if="message.author !== 'system'" class="text-xs text-muted">{{ author(message) }}<template v-if="via(message)"> · <span :dusk="`chat-via-${message.id}`">{{ via(message) }}</span></template> · {{ time(message.at) }}</p>
                        <p
                            class="inline-block whitespace-pre-wrap break-words text-sm text-left"
                            :class="message.author === 'system' ? '' : (message.author === 'visitor' ? 'rounded-lg px-3 py-2 bg-hover text-fg' : 'rounded-lg px-3 py-2 bg-accent text-on-accent')"
                        ><template v-for="(part, index) in parts(message.body)" :key="index"><a v-if="part.link" :href="part.text" target="_blank" rel="noopener noreferrer nofollow" class="underline">{{ part.text }}</a><template v-else>{{ part.text }}</template></template></p>
                    </li>
                </ol>
                <p v-if="current.seen && current.seen >= lastId" class="px-4 text-xs text-muted text-right" dusk="chat-seen">✓ {{ t.seen }}</p>

                <p v-if="error" class="px-4 pt-2 text-sm text-danger" role="alert" dusk="chat-error">⚠ {{ error }}</p>
                <form v-if="canAnswer && current.status === 'open'" class="p-4 border-t border-line flex gap-2 items-end" @submit.prevent="reply">
                    <label class="sr-only" for="chat-reply">{{ t.reply }}</label>
                    <textarea id="chat-reply" v-model="body" rows="2" maxlength="4000" :placeholder="t.reply" :class="field" dusk="chat-reply" @keydown="onKey" />
                    <button type="submit" class="px-4 py-2 rounded-md text-sm font-medium bg-accent text-on-accent disabled:opacity-60" :disabled="sending" dusk="chat-send">{{ sending ? t.sending : t.send }}</button>
                </form>
                <p v-else-if="!canAnswer" class="p-4 border-t border-line text-sm text-muted" dusk="chat-read-only">{{ t.read_only }}</p>
            </template>
        </section>
    </div>
</template>
