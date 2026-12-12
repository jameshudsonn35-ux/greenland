<div
    class="space-y-5"
    data-business-motion
    x-data="{
        observer: null,

        init() {
            const reveals = this.$el.querySelectorAll('.business-reveal');

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
                reveals.forEach((element) => element.classList.add('is-visible'));

                return;
            }

            this.$el.classList.add('business-reveals-ready');
            this.observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-visible');
                    this.observer.unobserve(entry.target);
                });
            }, { threshold: 0.18 });
            reveals.forEach((element) => this.observer.observe(element));
        },

        destroy() {
            this.observer?.disconnect();
        },
    }"
>
    <x-cms.page-sections :page="$page" template="business" :content="$sections" />
</div>
