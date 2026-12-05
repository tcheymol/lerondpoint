import { Controller } from '@hotwired/stimulus';
import PhotoSwipe from 'photoswipe';
import 'photoswipe/dist/photoswipe.min.css';

// The inline carousel is a CSS scroll-snap track (native swipe). A click on an image opens PhotoSwipe at that image.
export default class extends Controller {
    static targets = ['track', 'bullet'];
    static values = { zoomHint: String };

    prev(event) {
        if (!ignoreKey(event)) this.scrollTo(this.index - 1);
    }

    next(event) {
        if (!ignoreKey(event)) this.scrollTo(this.index + 1);
    }

    goTo({ params: { index } }) {
        this.scrollTo(index);
    }

    sync() {
        this.bulletTargets.forEach((bullet, i) => bullet.classList.toggle('active', i === this.index));
    }

    open(event) {
        const image = event.target.closest('img[data-full-src]');
        if (!image) return;

        const images = [...this.trackTarget.querySelectorAll('img[data-full-src]')];
        const pswp = new PhotoSwipe({
            dataSource: images.map(toSlide),
            index: images.indexOf(image),
        });
        pswp.on('uiRegister', () => {
            pswp.ui.registerElement({ name: 'zoom-hint', appendTo: 'root', html: this.zoomHintValue });
        });
        pswp.on('close', () => {
            const slides = [...this.trackTarget.children];
            this.scrollTo(slides.indexOf(images[pswp.currIndex].closest('li')), 'instant');
        });
        pswp.init();
    }

    get index() {
        return Math.round(this.trackTarget.scrollLeft / this.trackTarget.clientWidth);
    }

    scrollTo(index, behavior = 'smooth') {
        const count = this.trackTarget.children.length;
        const target = (index + count) % count;
        this.trackTarget.scrollTo({ left: target * this.trackTarget.clientWidth, behavior });
    }
}

// Arrow keys are bound on window: leave them to form fields and to PhotoSwipe, which has its own keyboard navigation.
function ignoreKey(event) {
    return event.target.closest('input, textarea, select, [contenteditable]') || document.querySelector('.pswp--open');
}

// PhotoSwipe needs the size of the full image before it loads it. The inline image is the "big" thumbnail
// (1024px max), so a thumbnail at that limit means the original is larger.
// ponytail: the original size is estimated (x3), store the real width and height at upload if zoom looks wrong.
const THUMB_MAX = 1024;
function toSlide(img) {
    const width = img.naturalWidth || window.innerWidth;
    const height = img.naturalHeight || window.innerHeight;
    const scale = Math.max(width, height) >= THUMB_MAX ? 3 : 1;

    return {
        src: img.dataset.fullSrc,
        msrc: img.currentSrc,
        width: width * scale,
        height: height * scale,
        alt: img.alt,
        element: img,
    };
}
