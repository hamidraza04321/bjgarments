/**
 * Home page banner slider: changes slide every 6 seconds, pauses while the
 * mouse is over it, and can be swiped on phones.
 */
export default (count) => ({
    i: 0,
    n: count,
    timer: null,
    touchX: null,

    init() {
        this.play();
    },

    go(k) {
        this.i = (k + this.n) % this.n;
        this.play();
    },

    play() {
        clearInterval(this.timer);

        if (this.n > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.timer = setInterval(() => (this.i = (this.i + 1) % this.n), 6000);
        }
    },

    stop() {
        clearInterval(this.timer);
    },

    swipeStart(event) {
        this.touchX = event.touches[0].clientX;
    },

    swipeEnd(event) {
        if (this.touchX === null) {
            return;
        }

        const distance = event.changedTouches[0].clientX - this.touchX;
        this.touchX = null;

        if (Math.abs(distance) > 40) {
            this.go(this.i + (distance < 0 ? 1 : -1));
        }
    },

    destroy() {
        clearInterval(this.timer);
    },
});
