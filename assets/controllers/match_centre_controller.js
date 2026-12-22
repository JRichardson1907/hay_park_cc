import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['filter', 'card', 'carousel', 'count', 'empty', 'previous', 'next'];

    connect() {
        this.resize = new ResizeObserver(() => this.updateArrows());
        this.resize.observe(this.carouselTarget);
        this.filter();
    }

    disconnect() {
        this.resize.disconnect();
    }

    quickLink(event) {
        const link = event.target.closest('a[href$="#match-centre"]');
        if (!link) return;

        for (const select of this.filterTargets) {
            select.selectedIndex = 0;
        }
        this.filterTargets[0].value = link.dataset.matches || '';
        this.filter();
    }

    filter() {
        let cards = this.cardTargets;
        for (const select of this.filterTargets) {
            const field = select.name;
            const selected = select.value;
            const values = [...new Set(cards.map(card => card.dataset[field]))].sort();
            select.options.length = 1;
            for (const value of values) {
                select.add(new Option(value, value));
            }
            if (values.includes(selected)) {
                select.value = selected;
                cards = cards.filter(card => card.dataset[field] === selected);
            }
        }

        for (const card of this.cardTargets) {
            card.hidden = !cards.includes(card);
        }

        this.countTarget.textContent = `${cards.length} match${cards.length === 1 ? '' : 'es'}`;
        this.emptyTarget.hidden = cards.length !== 0;
        this.carouselTarget.scrollLeft = 0;
        this.updateArrows();
    }

    previous() {
        this.scroll(-1);
    }

    next() {
        this.scroll(1);
    }

    scroll(direction) {
        const firstCard = this.cardTargets.find(
            card => !card.hidden
        );

        if (!firstCard) {
            return;
        }

        const gap = 20;
        const distance = firstCard.getBoundingClientRect().width + gap;

        this.carouselTarget.scrollBy({
            left: direction * distance,
            behavior: 'smooth'
        });
    }

    updateArrows() {
        const carousel = this.carouselTarget;
        const maxScroll = carousel.scrollWidth - carousel.clientWidth;

        this.previousTarget.disabled = carousel.scrollLeft <= 2;
        this.nextTarget.disabled =
            maxScroll <= 2 || carousel.scrollLeft >= maxScroll - 2;
    }
}
