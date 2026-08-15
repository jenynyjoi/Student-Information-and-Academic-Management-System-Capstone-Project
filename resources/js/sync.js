/**
 * Alpine-native equivalent of TanStack Query's invalidate-then-refetch loop.
 * The server stays the single source of truth; a "topic" here is what a
 * query key is there — a portal component registers a refetch function
 * against one or more topics during init(), and invalidate() runs every
 * refetch currently registered for the topics it's given.
 *
 * A burst of invalidations naming the same refetch coalesces into one
 * in-flight call rather than one per event, and a refetch failure is logged
 * rather than thrown — a dropped background refresh must never crash the
 * page the user is already looking at.
 */

const registry = new Map(); // topic -> Set<refetch>
const inFlight = new Map(); // refetch -> Promise

function runOnce(fn) {
    if (inFlight.has(fn)) {
        return inFlight.get(fn);
    }

    const promise = Promise.resolve()
        .then(() => fn())
        .catch((err) => {
            console.error('[sync] background refetch failed', err);
        })
        .finally(() => inFlight.delete(fn));

    inFlight.set(fn, promise);

    return promise;
}

function asList(topics) {
    return Array.isArray(topics) ? topics : [topics];
}

export const sync = {
    /**
     * @param {string|string[]} topics
     * @param {() => (Promise<void>|void)} refetch
     * @returns {() => void} unregister — call from an Alpine `destroy()`
     */
    register(topics, refetch) {
        const list = asList(topics);

        list.forEach((topic) => {
            if (!registry.has(topic)) {
                registry.set(topic, new Set());
            }

            registry.get(topic).add(refetch);
        });

        return () => list.forEach((topic) => registry.get(topic)?.delete(refetch));
    },

    /** @param {string|string[]} topics */
    invalidate(topics) {
        const fns = new Set();

        asList(topics).forEach((topic) => registry.get(topic)?.forEach((fn) => fns.add(fn)));

        fns.forEach((fn) => runOnce(fn));
    },

    /**
     * Every currently registered refetch, regardless of topic. Used once,
     * after a dropped WebSocket connection comes back — Reverb does not
     * replay events broadcast while a client was offline, so the only way to
     * catch up on what was missed is to re-ask the server for everything the
     * page currently has on screen.
     */
    invalidateAll() {
        const fns = new Set();

        registry.forEach((set) => set.forEach((fn) => fns.add(fn)));

        fns.forEach((fn) => runOnce(fn));
    },
};
