import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: "pusher",
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
    wsHost: `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusherapp.com`,
    wsPort: 80,
    wssPort: 443,
    forceTLS: false,  // Try HTTP first
    enabledTransports: ['ws', 'wss'],  // Allow both protocols
    disableStats: true,  // Disable stats to avoid some connection issues
});
