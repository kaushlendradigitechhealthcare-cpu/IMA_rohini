<?php
$doctors = fetch_all(
    'SELECT ' . DOCTOR_CARD_COLS .
    ' FROM doctors d
      WHERE d.is_active=1 AND d.is_pinned=1
      ORDER BY d.pin_order, d.name LIMIT 16'
);

if (!$doctors) return;
?>

<section class="section section--tint hx-infinite-docs">
    <div class="container">
        <?php section_head($s); ?>

        <div class="hx-infinite-docs__viewport" data-hx-infinite-docs>
            <div class="hx-infinite-docs__track">
                <?php foreach ($doctors as $d): ?>
                    <div class="hx-infinite-docs__item">
                        <?= render_doctor_card($d, true) ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <button
                class="hx-infinite-docs__arrow hx-infinite-docs__arrow--prev"
                type="button"
                aria-label="Previous doctors">
                <?= icon('chevron-left', 22) ?>
            </button>

            <button
                class="hx-infinite-docs__arrow hx-infinite-docs__arrow--next"
                type="button"
                aria-label="Next doctors">
                <?= icon('chevron-right', 22) ?>
            </button>
        </div>
    </div>
</section>

<style>
  
.hx-infinite-docs__viewport {
    position: relative;
    width: 100%;
    min-width: 0;
    overflow: hidden;
}

.hx-infinite-docs__track {
    display: flex;
    align-items: stretch;
    gap: 24px;
    width: 100%;
    will-change: transform;
    transition: transform 550ms ease-in-out;
}

.hx-infinite-docs__item {
    flex: 0 0 calc((100% - 72px) / 4);
    min-width: 0;
    box-sizing: border-box;
}

.hx-infinite-docs__item > * {
    width: 100%;
    height: 100%;
    box-sizing: border-box;
}

.hx-infinite-docs__arrow {
    position: absolute;
    top: 50%;
    z-index: 5;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    border: 0;
    border-radius: 50%;
    background: #fff;
    color: #008d4f;
    box-shadow: 0 5px 20px rgba(0, 0, 0, .08);
    cursor: pointer;
    transform: translateY(-50%);
}

.hx-infinite-docs__arrow--prev {
    left: 0;
}

.hx-infinite-docs__arrow--next {
    right: 0;
}

.hx-infinite-docs__arrow:hover {
    background: #008d4f;
    color: #fff;
}

@media (max-width: 1024px) {
    .hx-infinite-docs__item {
        flex-basis: calc((100% - 48px) / 3);
    }
}

@media (max-width: 768px) {
    .hx-infinite-docs__item {
        flex-basis: calc((100% - 24px) / 2);
    }
}

@media (max-width: 520px) {
    .hx-infinite-docs__track {
        gap: 16px;
    }

    .hx-infinite-docs__item {
        flex-basis: 100%;
    }

    .hx-infinite-docs__arrow {
        width: 38px;
        height: 38px;
    }
}

</style>

<script>
  
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-hx-infinite-docs]").forEach(function (slider) {
        const track = slider.querySelector(".hx-infinite-docs__track");
        const prev = slider.querySelector(".hx-infinite-docs__arrow--prev");
        const next = slider.querySelector(".hx-infinite-docs__arrow--next");

        if (!track || track.dataset.hxReady) return;
        track.dataset.hxReady = "true";

        const originals = Array.from(track.children);
        const count = originals.length;

        if (count < 2) return;

        // Duplicate all cards to create the looping section.
        originals.forEach(card => track.appendChild(card.cloneNode(true)));
        originals.forEach(card => track.appendChild(card.cloneNode(true)));

        let index = 0;
        let step = 0;
        let timer;
        let busy = false;

        function measure() {
            if (track.children.length < 2) return;

            const first = track.children[0];
            const second = track.children[1];

            step = second.offsetLeft - first.offsetLeft;

            if (!step) {
                step = first.getBoundingClientRect().width +
                    (parseFloat(getComputedStyle(track).gap) || 0);
            }

            track.style.transition = "none";
            track.style.transform = `translate3d(${-index * step}px, 0, 0)`;
            track.offsetHeight;
            track.style.transition = "transform 550ms ease-in-out";
        }

        function moveTo(target) {
            if (busy || !step) return;

            busy = true;
            index = target;

            track.style.transform = `translate3d(${-index * step}px, 0, 0)`;

            setTimeout(function () {
                if (index >= count) {
                    track.style.transition = "none";
                    index %= count;
                    track.style.transform = `translate3d(${-index * step}px, 0, 0)`;
                    track.offsetHeight;
                    track.style.transition = "transform 550ms ease-in-out";
                }

                busy = false;
            }, 570);
        }

        function nextSlide() {
            moveTo(index + 1);
        }

        function prevSlide() {
            if (busy) return;

            if (index === 0) {
                track.style.transition = "none";
                index = count;
                track.style.transform = `translate3d(${-index * step}px, 0, 0)`;
                track.offsetHeight;
                track.style.transition = "transform 550ms ease-in-out";
            }

            moveTo(index - 1);
        }

        function startAuto() {
            clearInterval(timer);
            timer = setInterval(nextSlide, 3000);
        }

        next?.addEventListener("click", function () {
            nextSlide();
            startAuto();
        });

        prev?.addEventListener("click", function () {
            prevSlide();
            startAuto();
        });

        slider.addEventListener("mouseenter", () => clearInterval(timer));
        slider.addEventListener("mouseleave", startAuto);

        window.addEventListener("resize", measure);

        measure();
        startAuto();
    });
});

</script>