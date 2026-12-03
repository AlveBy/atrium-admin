<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

/*
 * The built-in help of the panel's own pages (see docs/module-help.md).
 */
return [
    'guide' => 'https://atrium.alve-soft.com/docs',

    'pages' => [
        'dashboard' => [
            'summary' => 'Panelin ilk ekranı: son değişiklikler, site hızı ve modüllerin kutucukları.',
            'about' => 'Gösterge paneli her gün göz atmaya değer olanları bir araya getirir. Her modül kendi kutucuğunu ekleyebilir ve her kutucuk ilgili bölüme götürür. Bir kutucuğun ne gösterdiği, rollerinizin görmenize izin verdiklerine bağlıdır.',
            'steps' => [
                'Çalışmaya başlamak için soldaki menüden bir bölüm seçin.',
                'Üst bilgide siteyi seçin: listeler ve kutucuklar o sitenin kayıtlarını gösterir.',
            ],
            'related' => ['activity', 'modules'],
        ],
        'sites' => [
            'summary' => 'Bu panelin yönettiği siteler; her birinin kendi alan adı veya klasörü ve kendi dilleri vardır.',
            'about' => 'Tek bir panel ve tek bir veritabanı birçok siteye hizmet verebilir. Bir site alan adıyla (shop.example.com) ya da içindeki bir klasörle (example.com/shop/) belirlenir. Çoğu modülün kayıtları tek bir siteye aittir; üzerinde çalıştığınız siteyi üst bilgide seçin.',
            'steps' => [
                'İlk siteyi açın ve adresini ve adını kontrol edin.',
                'Gerektiğinde kendi alan adı veya klasörü olan başka bir site ekleyin.',
                '“Yöneticiler” bölümünde her yöneticiye çalışabileceği siteleri verin.',
            ],
            'empty' => 'Bu kurulumun siteleri burada görünür. Her zaman en az bir site vardır.',
            'related' => ['languages', 'users'],
        ],
        'languages' => [
            'summary' => 'İçeriğin yazıldığı diller. Panelin kendi dili üst bilgide seçilir.',
            'about' => 'Bir kaydın çevrilebilir her alanının bu dillerin her birinde bir değeri vardır ve sitenin her dilde bir sürümü bulunur. Dillerden biri varsayılandır: başka bir dilde boş bırakılan alan, varsayılan dildeki değerini gösterir.',
            'steps' => [
                'Varsayılan dili kontrol edin.',
                'Ziyaretçilerinizin okuduğu dilleri ekleyin.',
                'Bir kaydı açın ve çevirisini doldurmak için formun üstündeki dili değiştirin.',
            ],
            'empty' => 'İçerik dilleri burada görünür. İlk dili ekleyin: sitenin en az bir dile ihtiyacı vardır.',
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#content-languages-and-sites',
        ],
        'users' => [
            'summary' => 'Bu panele giriş yapan kişiler, rolleri ve açabilecekleri siteler.',
            'about' => 'Bir yönetici haklarını rollerden alır: rol, hangi bölümleri görebileceğini ve oralarda ne yapabileceğini belirler. Süper yönetici her şeyi yapabilir. Her yönetici ayrıca sitelerin bir kısmıyla sınırlandırılabilir.',
            'steps' => [
                'Yerleşik roller yetmiyorsa önce rolleri oluşturun.',
                'E-posta adresi ve rolüyle bir yönetici ekleyin.',
                'Diğer siteleri görmemesi gerekiyorsa onu bazı sitelerle sınırlandırın.',
            ],
            'empty' => 'Yöneticiler burada görünür. Panelde çalışan her kişi için bir yönetici ekleyin.',
            'related' => ['roles', 'sites', 'api-tokens'],
        ],
        'roles' => [
            'summary' => 'Hak kümeleri: bir rolün hangi bölümleri gördüğü ve oralarda oluşturup düzenleyip silebileceği.',
            'about' => 'Rol yöneticilere verilir. Her bölüm için görüntüleme, oluşturma, düzenleme ve silmeyi ayrı ayrı açar; ayrıca yorumları denetlemek gibi bölümün kendi haklarını da. Birden çok rolü olan bir yönetici bunların hepsinin haklarına sahiptir.',
            'steps' => [
                'Editör veya Yönetici gibi bir görevin adını taşıyan bir rol oluşturun.',
                'Açacağı bölümleri ve her birinde neler yapabileceğini işaretleyin.',
                'Rolü “Yöneticiler” bölümünde yöneticilere verin.',
            ],
            'empty' => 'Roller burada görünür. Paneldeki her görev türü için bir rol oluşturun.',
            'related' => ['users'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#permissions',
        ],
        'api-tokens' => [
            'summary' => 'İçeriği API üzerinden okuyan veya değiştiren programlar ve yapay zekâ asistanları için anahtarlar.',
            'about' => 'Bir belirteç, /api/v1 adresindeki API’ye ve yapay zekâ asistanları için MCP adresine erişim sağlar. Yalnızca seçtiğiniz bölümleri okuyabilir veya yazabilir ve hiçbir zaman sahibinden fazlasını yapamaz. Belirteç yalnızca bir kez, oluşturulduğunda gösterilir.',
            'steps' => [
                'Bir belirteç oluşturun ve okuyup yazabileceği bölümleri seçin.',
                'Program ona yalnızca bir süre için ihtiyaç duyuyorsa bir son kullanma tarihi belirleyin.',
                'Belirteci hemen kopyalayın: bir daha gösterilmez.',
            ],
            'empty' => 'API belirteçleriniz burada görünür. Her program veya asistan için bir tane oluşturun.',
            'related' => ['users', 'roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#api-tokens',
        ],
        'activity' => [
            'summary' => 'Her bölümde kimin neyi ne zaman değiştirdiği, eski ve yeni değerleriyle.',
            'about' => 'Her oluşturma, değişiklik, silme ve geri yükleme, kimin yaptığı ve nereden yaptığıyla birlikte buraya yazılır: panel, API, içe aktarma veya komut. Her kayıt değişen alanları, önceki ve şimdiki değerlerini listeler.',
            'steps' => [
                'Bir değişikliği bulmak için modüle, yöneticiye veya tarihlere göre filtreleyin.',
                'Kaydın şu anki hâlini görmek için onu ilgili satırdan açın.',
                'Silinmiş bir kaydı “Çöp kutusu” bölümünden geri getirin.',
            ],
            'empty' => 'Biri bir kaydı kaydeder kaydetmez değişiklikler burada görünür.',
            'related' => ['trash'],
            'guide' => 'https://atrium.alve-soft.com/docs/history',
        ],
        'trash' => [
            'summary' => 'Silinmiş kayıtlar; geri getirilebilmeleri için burada tutulur.',
            'about' => 'Bir bölümde silinen kayıt önce buraya gelir. “Geri yükle” onu eski yerine koyar; “Kalıcı olarak sil” onu dosyaları ve sürümleriyle birlikte kaldırır ve bu geri alınamaz. Site, buradaki eski kayıtları birkaç gün sonra kendiliğinden silebilir.',
            'steps' => [
                'Kaydı modülüne göre bulun.',
                'Geri yükleyin ya da gerekmiyorsa kalıcı olarak silin.',
            ],
            'empty' => 'Herhangi bir bölümde silinen kayıtlar burada görünür.',
            'related' => ['activity'],
            'guide' => 'https://atrium.alve-soft.com/docs/history#trash',
        ],
        'map-settings' => [
            'summary' => 'Her site için sitenin hangi haritayı gösterdiği (OpenStreetMap, Yandex veya Google) ve anahtarları.',
            'about' => 'Formlardaki harita alanları, kayıt sayfalarındaki haritalar ve site oluşturucunun harita bloğu burada seçilen sağlayıcıyı kullanır. OpenStreetMap anahtar gerektirmez; Yandex Maps ve Google Maps hesabınızın anahtarını ister.',
            'steps' => [
                'Üst bilgide siteyi seçin.',
                'Sağlayıcıyı seçin ve gerekiyorsa anahtarını yapıştırın.',
                'Kaydedin ve kontrol etmek için haritalı bir sayfa açın.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/maps',
        ],
        'modules' => [
            'summary' => 'Kurulu modüller: onları kapatıp açın ve ayarlarını değiştirin.',
            'about' => 'Modül, panele bölümler ve siteye sayfalar ekleyen bir pakettir; örneğin Haberler veya Yorumlar. Bir modülü kapatmak bölümlerini ve sayfalarını gizler ama kayıtlarını ve ayarlarını korur. Bir modülün ayarları kendi satırından açılır.',
            'steps' => [
                'Bir modülün ayarlarını kendi satırından açın.',
                'Menüyü kısa tutmak için sitenin kullanmadığı modülleri kapatın.',
            ],
            'related' => ['roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules',
        ],
        'cache' => [
            'summary' => 'Önbelleğin ne kadar iyi çalıştığı ve ne kadar veri tuttuğu; bir modül, bir site veya tümü için temizleyin.',
            'about' => 'Sayfaların hızlı açılması için site, kayıtların ve listelerin hazır kopyalarını tutar. Kaydetme yalnızca değiştirdiği kısmı temizler; bu yüzden elle temizlemek nadiren gerekir: bir dağıtımdan sonra ya da bir sayfa eski bir şey gösterdiğinde.',
            'steps' => [
                'İsabet oranına bakın: ne kadar yüksekse site o kadar hızlıdır.',
                'Her şeyi değil, bir modülü veya bir siteyi temizleyin.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/cache',
        ],
        'filemanager' => [
            'summary' => 'Panele yüklenen tüm resimler ve dosyalar; bulup yeniden kullanmak için.',
            'about' => 'Herhangi bir formda yüklenen dosyalar koleksiyonlara ayrılarak buraya gelir. Buradan seçilen bir dosya, iki kez yüklenmeden başka bir kaydın alanına konur. Bir dosyayı ancak hiçbir kayıt onu artık kullanmıyorsa kaldırın: kullanan kayıt resmini kaybeder.',
            'steps' => [
                'Dosya yükleyin ya da birini bulmak için resimlere ve belgelere göre filtreleyin.',
                'Daha önce yüklediğiniz bir dosyayı adıyla arayın.',
            ],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#files-and-images',
        ],
    ],
];
