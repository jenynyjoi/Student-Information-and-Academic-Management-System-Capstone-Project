import { sync } from './sync';

/**
 * Binds a private Echo channel to the sync engine. Every `.sync` event it
 * receives carries only topic names — never the record itself, see
 * App\Support\RealtimeSync on the backend — which `sync.invalidate()` turns
 * into background refetches of whatever a portal component actually
 * registered for those topics.
 *
 * Echo/Pusher already retries a dropped socket on its own with backoff, but
 * events broadcast while disconnected are gone for good once the socket
 * comes back — Reverb does not replay history. The one thing this module
 * adds on top of Echo's own reconnection is a full `invalidateAll()` the
 * moment the connection is restored after actually having dropped, so a
 * missed event still gets caught up on rather than silently lost.
 */
let everConnected = false;
let wasDown = false;
let connectionWatched = false;

function watchConnection() {
    if (connectionWatched) {
        return;
    }

    const connection = window.Echo?.connector?.pusher?.connection;

    if (!connection) {
        return;
    }

    connectionWatched = true;

    connection.bind('state_change', (states) => {
        if (states.current === 'connected') {
            if (everConnected && wasDown) {
                sync.invalidateAll();
            }

            everConnected = true;
            wasDown = false;

            return;
        }

        if (['unavailable', 'failed', 'disconnected'].includes(states.current)) {
            wasDown = true;
        }
    });
}

/**
 * @param {string} channelName - e.g. "registrar.workspace", "student.42"
 * @returns {import('laravel-echo').PrivateChannel}
 */
export function onSync(channelName) {
    watchConnection();

    const channel = window.Echo.private(channelName);

    channel.listen('.sync', (event) => {
        sync.invalidate(event?.topics ?? []);
    });

    return channel;
}

window.MMSCRealtime = { sync, onSync };
