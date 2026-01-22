(function($){
    'use strict';

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    async function registerServiceWorker() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            return;
        }
        try {
            const swUrl = window.blodsporData && window.blodsporData.serviceWorkerUrl ? window.blodsporData.serviceWorkerUrl : '/blodspor-sw.js';
            const reg = await navigator.serviceWorker.register(swUrl);
            return reg;
        } catch (e) {
            console.warn('Kunne ikke registrere service worker', e);
        }
    }

    async function askPermission() {
        if (!('Notification' in window)) return false;
        if (Notification.permission === 'granted') return true;
        const result = await Notification.requestPermission();
        return result === 'granted';
    }

    async function subscribeUser(reg) {
        if (!reg || !('pushManager' in reg)) return null;
        try {
            let options = {};
            if (window.blodsporData && window.blodsporData.vapidPublicKey) {
                options = {
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(window.blodsporData.vapidPublicKey)
                };
            } else {
                options = { userVisibleOnly: true };
            }
            const sub = await reg.pushManager.subscribe(options);
            return sub;
        } catch (e) {
            console.warn('Kunne ikke abonnere på push', e);
            return null;
        }
    }

    async function saveSubscription(sub) {
        if (!sub) return;
        try {
            const payload = sub.toJSON();
            await $.post(window.blodsporData.ajax_url, {
                action: 'blodspor_push_save_subscription',
                nonce: window.blodsporData.nonce,
                subscription: payload
            });
        } catch (e) {
            console.warn('Kunne ikke lagre abonnement', e);
        }
    }

    $(document).ready(async function(){
        if (!window.blodsporData) return;
        const granted = await askPermission();
        if (!granted) return;
        const reg = await registerServiceWorker();
        const sub = await (reg ? reg.pushManager.getSubscription() : null);
        if (!sub) {
            const newSub = await subscribeUser(reg);
            await saveSubscription(newSub);
        } else {
            await saveSubscription(sub);
        }
    });
})(jQuery);
