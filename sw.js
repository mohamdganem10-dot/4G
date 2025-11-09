// Service Worker لتطبيق MikroTik Control Panel
const CACHE_NAME = 'mikrotik-cp-v1.0.0';
const STATIC_CACHE = 'mikrotik-static-v1.0.0';
const DYNAMIC_CACHE = 'mikrotik-dynamic-v1.0.0';

// الملفات التي سيتم تخزينها مؤقتاً
const STATIC_ASSETS = [
  '/',
  '/index.php',
  '/login.php',
  '/dashboard.php',
  '/users.php',
  '/backup.php',
  '/restore.php',
  '/diagnostics.php',
  '/monitoring.php',
  '/settings.php',
  '/card_designer.php',
  '/manifest.json',
  '/offline.html',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css',
  'https://cdn.jsdelivr.net/npm/chart.js'
];

// تثبيت Service Worker
self.addEventListener('install', event => {
  console.log('Service Worker: Installing...');
  event.waitUntil(
    caches.open(STATIC_CACHE)
      .then(cache => {
        console.log('Service Worker: Caching static assets');
        return cache.addAll(STATIC_ASSETS);
      })
      .then(() => self.skipWaiting())
  );
});

// تفعيل Service Worker
self.addEventListener('activate', event => {
  console.log('Service Worker: Activating...');
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheName !== STATIC_CACHE && cacheName !== DYNAMIC_CACHE) {
            console.log('Service Worker: Deleting old cache:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

// اعتراض الطلبات
self.addEventListener('fetch', event => {
  const { request } = event;
  const url = new URL(request.url);

  // تخطي الطلبات غير الآمنة
  if (url.protocol !== 'http:' && url.protocol !== 'https:') {
    return;
  }

  // تخطي الطلبات إلى API
  if (url.pathname.startsWith('/api_') ||
      url.pathname.includes('apiMikrotik.php') ||
      url.pathname.includes('backup_cron.php')) {
    return;
  }

  // تخطي الطلبات POST
  if (request.method !== 'GET') {
    return;
  }

  event.respondWith(
    caches.match(request)
      .then(response => {
        if (response) {
          return response;
        }

        return fetch(request)
          .then(response => {
            // تخزين الاستجابات الناجحة مؤقتاً
            if (response.status === 200 && response.type === 'basic') {
              const responseClone = response.clone();
              caches.open(DYNAMIC_CACHE)
                .then(cache => {
                  cache.put(request, responseClone);
                });
            }
            return response;
          })
          .catch(() => {
            // إرجاع صفحة خطأ إذا كان الاتصال غير متوفر
            if (request.destination === 'document') {
              return caches.match('/offline.html') || new Response(
                `<!DOCTYPE html>
                <html lang="ar" dir="rtl">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>غير متصل - MikroTik Control Panel</title>
                    <style>
                        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f8f9fa; }
                        .offline-icon { font-size: 4rem; color: #dc3545; margin: 20px 0; }
                        h1 { color: #333; }
                        p { color: #666; max-width: 400px; margin: 0 auto 30px; }
                        button { background: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; }
                        button:hover { background: #0056b3; }
                    </style>
                </head>
                <body>
                    <div class="offline-icon">📱</div>
                    <h1>لا يوجد اتصال بالإنترنت</h1>
                    <p>يبدو أن اتصالك بالإنترنت مقطوع. يمكنك الاستمرار في استخدام التطبيق للصفحات المحفوظة مؤقتاً.</p>
                    <button onclick="window.location.reload()">إعادة المحاولة</button>
                </body>
                </html>`,
                { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
              );
            }
          });
      })
  );
});

// معالجة الرسائل من التطبيق الرئيسي
self.addEventListener('message', event => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

// تحديث تلقائي للتطبيق
self.addEventListener('message', event => {
  if (event.data && event.data.type === 'GET_VERSION') {
    event.ports[0].postMessage({ version: CACHE_NAME });
  }
});
