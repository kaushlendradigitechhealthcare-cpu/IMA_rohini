
<?php
/* Patient Testimonials – Admin > Home Page > Testimonials. */

$testis = fetch_all(
    'SELECT name, subtitle, message, image, rating
     FROM testimonials
     WHERE is_active = 1
     ORDER BY sort_order, id DESC
     LIMIT 12'
);

if (!$testis) return;

$avg = array_sum(
    array_map(fn($x) => (int) $x['rating'], $testis)
) / count($testis);
?>

<section class="section hx-patient-reviews" id="testimonials">

    <div class="container">

        <?php section_head($s); ?>

        <!-- Overall Rating -->
        <div class="hx-patient-reviews__summary" data-reveal>
         

        </div>

        <!-- Testimonials Carousel -->
        <div class="hx-patient-reviews__carousel"
             data-hx-patient-reviews
             data-reveal>

            <div class="hx-patient-reviews__viewport">

                <div class="hx-patient-reviews__track">

                    <?php foreach ($testis as $t):

                        $cleanName = preg_replace(
                            '/^(dr\.?|mr\.?|mrs\.?|ms\.?)\s+/i',
                            '',
                            trim($t['name'])
                        );

                        $ini = strtoupper(
                            mb_substr($cleanName, 0, 1)
                        );

                        $rating = max(0, min(5, (int) $t['rating']));
                    ?>

                        <div class="hx-patient-reviews__slide">

                            <blockquote class="hx-patient-reviews__card">

                                <!-- Quote Icon -->
                                <span class="hx-patient-reviews__quote-icon"
                                      aria-hidden="true">
                                    <?= icon('quote', 26) ?>
                                </span>

                                <!-- Google Logo and Rating -->
                                <div class="hx-patient-reviews__rating">

                                    <svg class="hx-patient-reviews__rating-logo"
                                         xmlns="http://www.w3.org/2000/svg"
                                         viewBox="0 0 48 48"
                                         role="img"
                                         aria-label="Google">

                                        <path fill="#4285F4"
                                            d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11a9.4 9.4 0 0 1-4.1 6.2v5.1h6.6c3.9-3.6 6.1-8.8 6.1-15z"/>

                                        <path fill="#34A853"
                                            d="M24 44c5.5 0 10.1-1.8 13.5-4.9l-6.6-5.1c-1.8 1.2-4.1 2-6.9 2-5.3 0-9.8-3.6-11.4-8.4H5.8v5.3A20 20 0 0 0 24 44z"/>

                                        <path fill="#FBBC05"
                                            d="M12.6 27.6a12 12 0 0 1 0-7.2v-5.3H5.8a20 20 0 0 0 0 17.8z"/>

                                        <path fill="#EA4335"
                                            d="M24 12c3 0 5.7 1 7.8 3.1l5.8-5.8C34.1 5.9 29.5 4 24 4A20 20 0 0 0 5.8 15.1l6.8 5.3C14.2 15.6 18.7 12 24 12z"/>

                                    </svg>

                                    <div class="hx-patient-reviews__rating-stars"
                                         role="img"
                                         aria-label="<?= $rating ?> out of 5 stars">

                                        <?php for ($i = 0; $i < $rating; $i++): ?>
                                            <span aria-hidden="true">★</span>
                                        <?php endfor; ?>

                                    </div>

                                </div>

                                <!-- Review Message -->
                                <p class="hx-patient-reviews__message">
                                    <?= e($t['message']) ?>
                                </p>

                                <!-- Patient Information -->
                                <footer class="hx-patient-reviews__footer">

                                    <?php if (
                                        $t['image'] &&
                                        upload_exists($t['image'])
                                    ): ?>

                                        <img
                                            class="hx-patient-reviews__avatar"
                                            src="<?= e(upload_url($t['image'])) ?>"
                                            alt=""
                                            width="46"
                                            height="46"
                                            loading="lazy">

                                    <?php else: ?>

                                        <span class="hx-patient-reviews__avatar-fallback"
                                              aria-hidden="true">
                                            <?= e($ini) ?>
                                        </span>

                                    <?php endif; ?>

                                    <div class="hx-patient-reviews__patient-info">

                                        <strong><?= e($t['name']) ?></strong>

                                        <?php if (!empty($t['subtitle'])): ?>
                                            <span><?= e($t['subtitle']) ?></span>
                                        <?php endif; ?>

                                    </div>

                                    <span class="hx-patient-reviews__verified"
                                          title="<?= e(t('testi_badge')) ?>">

                                        <?= icon('badge-check', 16) ?>
                                        <?= e(t('testi_badge')) ?>

                                    </span>

                                </footer>

                            </blockquote>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

            <!-- Navigation -->
            <button
                class="hx-patient-reviews__arrow hx-patient-reviews__arrow--prev"
                type="button"
                aria-label="Previous reviews">

                <?= icon('chevron-left', 22) ?>

            </button>

            <button
                class="hx-patient-reviews__arrow hx-patient-reviews__arrow--next"
                type="button"
                aria-label="Next reviews">

                <?= icon('chevron-right', 22) ?>

            </button>

        </div>

    </div>

</section>

<style>
  
/* ==========================================
   PATIENT REVIEWS - UNIQUE CAROUSEL STYLES
========================================== */

.hx-patient-reviews {
    overflow: hidden;
}

.hx-patient-reviews__summary {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    margin: 0 auto 38px;
}

.hx-patient-reviews__google-brand {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    margin-bottom: 10px;
}

.hx-patient-reviews__google-logo {
    width: 30px;
    height: 30px;
    flex-shrink: 0;
}

.hx-patient-reviews__google-brand span {
    color: #202124;
    font-size: 18px;
    font-weight: 600;
}

.hx-patient-reviews__average {
    color: #202124;
    font-size: 34px;
    line-height: 1.2;
}

.hx-patient-reviews__summary-stars {
    display: flex;
    gap: 4px;
    margin: 9px 0;
    color: #fbbc04;
    font-size: 24px;
    line-height: 1;
}

.hx-patient-reviews__summary small {
    color: #6b7280;
    font-size: 13px;
}

/* Carousel viewport */

.hx-patient-reviews__carousel {
    position: relative;
    width: 100%;
    min-width: 0;
}

.hx-patient-reviews__viewport {
    width: 100%;
    overflow: hidden;
    padding: 12px 2px 22px;
    box-sizing: border-box;
}

.hx-patient-reviews__track {
    display: flex;
    align-items: stretch;
    gap: 24px;
    width: 100%;
    transform: translate3d(0, 0, 0);
    transition: transform 550ms ease-in-out;
    will-change: transform;
}

.hx-patient-reviews__slide {
    flex: 0 0 calc((100% - 48px) / 3);
    min-width: 0;
    display: flex;
    align-items: stretch;
    box-sizing: border-box;
}

.hx-patient-reviews__card {
    position: relative;
    display: flex;
    flex-direction: column;
    width: 100%;
    min-width: 0;
    margin: 0;
    padding: 28px 24px;
    box-sizing: border-box;
    border: 1px solid #e9edf2;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 8px 28px rgba(20, 35, 50, 0.06);
        border: 1px solid #ed7817;

}

.hx-patient-reviews__quote-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    margin-bottom: 17px;
    border-radius: 50%;
    background: #f1f7f4;
    color: #16845a;
}

/* Google logo + review stars */

.hx-patient-reviews__rating {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 15px;
}

.hx-patient-reviews__rating-logo {
    width: 25px;
    height: 25px;
    flex-shrink: 0;
}

.hx-patient-reviews__rating-stars {
    display: inline-flex;
    flex-wrap: nowrap;
    align-items: center;
    gap: 3px;
    color: #fbbc04;
    font-size: 19px;
    line-height: 1;
}

.hx-patient-reviews__message {
    margin: 0 0 24px;
    color: #4b5563;
    font-size: 15px;
    line-height: 1.8;
    overflow-wrap: anywhere;
}

/* Patient details */

.hx-patient-reviews__footer {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: auto;
    padding-top: 18px;
    border-top: 1px solid #edf0f3;
}

.hx-patient-reviews__avatar,
.hx-patient-reviews__avatar-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 46px;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    object-fit: cover;
    background: #eaf4ef;
    color: #16845a;
    font-size: 17px;
    font-weight: 700;
}

.hx-patient-reviews__patient-info {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    min-width: 0;
    gap: 4px;
}

.hx-patient-reviews__patient-info strong {
    color: #202124;
    font-size: 14px;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.hx-patient-reviews__patient-info > span {
    color: #6b7280;
    font-size: 12px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.hx-patient-reviews__verified {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    flex: 0 0 auto;
    color: #16845a;
    font-size: 11px;
}

/* Navigation buttons */

.hx-patient-reviews__arrow {
    position: absolute;
    top: 50%;
    z-index: 5;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    padding: 0;
    border: 1px solid #e5e7eb;
    border-radius: 50%;
    background: #fff;
    color: #16845a;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.10);
    cursor: pointer;
    transform: translateY(-50%);
    transition: background 0.2s ease, color 0.2s ease;
}

.hx-patient-reviews__arrow:hover {
    background: #16845a;
    color: #fff;
}

.hx-patient-reviews__arrow--prev {
    left: -12px;
}

.hx-patient-reviews__arrow--next {
    right: -12px;
}

.hx-patient-reviews__arrow:focus-visible {
    outline: 2px solid #16845a;
    outline-offset: 3px;
}

/* Tablet */

@media (max-width: 1024px) {
    .hx-patient-reviews__track {
        gap: 20px;
    }

    .hx-patient-reviews__slide {
        flex-basis: calc((100% - 40px) / 3);
    }

    .hx-patient-reviews__card {
        padding: 23px 19px;
    }

    .hx-patient-reviews__verified {
        font-size: 10px;
    }
}

/* Small tablet */

@media (max-width: 768px) {
    .hx-patient-reviews__track {
        gap: 20px;
    }

    .hx-patient-reviews__slide {
        flex-basis: calc((100% - 20px) / 2);
    }

    .hx-patient-reviews__summary {
        margin-bottom: 28px;
    }

    .hx-patient-reviews__arrow--prev {
        left: 2px;
    }

    .hx-patient-reviews__arrow--next {
        right: 2px;
    }
}

/* Mobile */

@media (max-width: 520px) {
    .hx-patient-reviews__track {
        gap: 16px;
    }

    .hx-patient-reviews__slide {
        flex-basis: 100%;
    }

    .hx-patient-reviews__card {
        padding: 23px 20px;
    }

    .hx-patient-reviews__message {
        font-size: 14px;
        line-height: 1.75;
    }

    .hx-patient-reviews__arrow {
        width: 36px;
        height: 36px;
    }

    .hx-patient-reviews__arrow--prev {
        left: 5px;
    }

    .hx-patient-reviews__arrow--next {
        right: 5px;
    }

    .hx-patient-reviews__google-brand span {
        font-size: 16px;
    }

    .hx-patient-reviews__google-logo {
        width: 26px;
        height: 26px;
    }

    .hx-patient-reviews__verified {
        font-size: 10px;
    }
}

/* Respect reduced-motion preferences */

@media (prefers-reduced-motion: reduce) {
    .hx-patient-reviews__track {
        transition-duration: 0.01ms;
    }

    .hx-patient-reviews__arrow {
        transition: none;
    }
}

</style>

<script>
  
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-hx-patient-reviews]").forEach(function (carousel) {
        const viewport = carousel.querySelector(
            ".hx-patient-reviews__viewport"
        );
        const track = carousel.querySelector(
            ".hx-patient-reviews__track"
        );
        const prevButton = carousel.querySelector(
            ".hx-patient-reviews__arrow--prev"
        );
        const nextButton = carousel.querySelector(
            ".hx-patient-reviews__arrow--next"
        );

        if (!viewport || !track || track.dataset.initialized) return;
        track.dataset.initialized = "true";

        const originals = Array.from(track.children);
        const count = originals.length;

        if (count < 2) {
            if (prevButton) prevButton.hidden = true;
            if (nextButton) nextButton.hidden = true;
            return;
        }

        let index = count;
        let step = 0;
        let timer = null;
        let isAnimating = false;
        let resizeTimer = null;

        // Clone a full set before and after the originals.
        const beforeClones = originals.map(card => card.cloneNode(true));
        const afterClones = originals.map(card => card.cloneNode(true));

        beforeClones.forEach(card => track.insertBefore(card, track.firstChild));
        afterClones.forEach(card => track.appendChild(card));

        track.style.transition = "none";

        function measure() {
            const first = track.children[0];
            const second = track.children[1];

            if (!first || !second) return;

            // offsetLeft difference includes the actual card width and gap.
            step = second.offsetLeft - first.offsetLeft;

            track.style.transition = "none";
            track.style.transform =
                `translate3d(${-index * step}px, 0, 0)`;

            track.offsetHeight;

            track.style.transition = "transform 550ms ease-in-out";
        }

        function normalizeIndex() {
            if (index >= count * 2) {
                index -= count;
            } else if (index < count) {
                index += count;
            }

            track.style.transition = "none";
            track.style.transform =
                `translate3d(${-index * step}px, 0, 0)`;

            track.offsetHeight;
            track.style.transition = "transform 550ms ease-in-out";
        }

        function move(direction) {
            if (isAnimating || !step) return;

            isAnimating = true;
            index += direction;

            track.style.transform =
                `translate3d(${-index * step}px, 0, 0)`;
        }

        track.addEventListener("transitionend", function (event) {
            if (event.target !== track || event.propertyName !== "transform") {
                return;
            }

            normalizeIndex();
            isAnimating = false;
        });

        function nextSlide() {
            move(1);
        }

        function previousSlide() {
            move(-1);
        }

        function startAutoplay() {
            stopAutoplay();

            if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
                return;
            }

            timer = setInterval(nextSlide, 3000);
        }

        function stopAutoplay() {
            if (timer !== null) {
                clearInterval(timer);
                timer = null;
            }
        }

        if (nextButton) {
            nextButton.addEventListener("click", function () {
                nextSlide();
                startAutoplay();
            });
        }

        if (prevButton) {
            prevButton.addEventListener("click", function () {
                previousSlide();
                startAutoplay();
            });
        }

        carousel.addEventListener("mouseenter", stopAutoplay);
        carousel.addEventListener("mouseleave", startAutoplay);

        carousel.addEventListener("focusin", stopAutoplay);
        carousel.addEventListener("focusout", function (event) {
            if (!carousel.contains(event.relatedTarget)) {
                startAutoplay();
            }
        });

        document.addEventListener("visibilitychange", function () {
            if (document.hidden) {
                stopAutoplay();
            } else {
                startAutoplay();
            }
        });

        window.addEventListener("resize", function () {
            clearTimeout(resizeTimer);

            resizeTimer = setTimeout(function () {
                // Keep the current position and recalculate card geometry.
                measure();
            }, 120);
        });

        // Initialize at the first original card.
        measure();
        startAutoplay();
    });
});

</script>