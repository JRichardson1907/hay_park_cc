import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    connect() {
        // Facebook lays out the timeline using its URL width, even inside a fluid iframe.
        this.observer = new ResizeObserver(([entry]) => {
            const width = Math.floor(entry.contentRect.width);
            if (!width) return;

            const url = new URL(this.element.dataset.src);
            url.searchParams.set('width', width);
            if (this.element.src !== url.href) {
                this.element.src = url.href;
            }
        });
        this.observer.observe(this.element);
        this.element.hidden = false;
    }

    disconnect() {
        this.observer.disconnect();
    }
}
