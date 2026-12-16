import React, { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react';
import { ArrowRight, X } from 'lucide-react';
import gsap from 'gsap';
import '../../css/grand-opening.css';

const SESSION_STORAGE_KEY = 'rasa_grand_opening_seen';

type GrandOpeningProps = {
    logoWebp: string;
    logoFallback: string;
    onComplete: () => void;
};

type CelebrationParticle = {
    x: number;
    y: number;
    vx: number;
    vy: number;
    size: number;
    rotation: number;
    spin: number;
    tilt: number;
    tiltSpeed: number;
    color: string;
    alpha: number;
    kind: 'petal' | 'flower' | 'sparkle';
};

const PETAL_COLORS = [
    '#c81e3f',
    '#e03e5c',
    '#f39eb0',
    '#e6b94c',
    '#f7dc8d',
    '#fff4db',
];

const FLOWER_COLORS = [
    '#d92649',
    '#f07592',
    '#eab949',
    '#fff3d6',
];

function markIntroSeen(): void {
    try {
        window.sessionStorage.setItem(SESSION_STORAGE_KEY, '1');
    } catch {
        // Ignore restricted storage environments.
    }
}

export function shouldShowGrandOpening(): boolean {
    if (typeof window === 'undefined') return false;
    try {
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            markIntroSeen();
            return false;
        }
        return window.sessionStorage.getItem(SESSION_STORAGE_KEY) !== '1';
    } catch {
        return false;
    }
}

export function GrandOpening({ logoWebp, logoFallback, onComplete }: GrandOpeningProps) {
    const overlayRef = useRef<HTMLDivElement | null>(null);
    const frontCoverRef = useRef<HTMLDivElement | null>(null);
    const sealRef = useRef<HTMLDivElement | null>(null);
    const glowRef = useRef<HTMLDivElement | null>(null);
    const spreadRef = useRef<HTMLDivElement | null>(null);
    const kickerRef = useRef<HTMLParagraphElement | null>(null);
    const logoWrapRef = useRef<HTMLDivElement | null>(null);
    const titleRef = useRef<HTMLHeadingElement | null>(null);
    const subtitleRef = useRef<HTMLParagraphElement | null>(null);
    const ruleRef = useRef<HTMLDivElement | null>(null);
    const taglineRef = useRef<HTMLParagraphElement | null>(null);
    const ctaRef = useRef<HTMLDivElement | null>(null);
    const canvasRef = useRef<HTMLCanvasElement | null>(null);
    const triggerBlastRef = useRef<((scale?: number) => void) | null>(null);
    const timelineRef = useRef<gsap.core.Timeline | null>(null);
    const closingRef = useRef(false);
    const [logoFailed, setLogoFailed] = useState(false);

    // Swap out the pre-boot crimson curtain immediately on mount so the site never flashes first.
    useLayoutEffect(() => {
        document.documentElement.classList.remove('rasa-go-pending');
    }, []);

    const dismissOverlay = useCallback((immediate = false) => {
        if (closingRef.current) return;
        closingRef.current = true;
        markIntroSeen();
        document.documentElement.classList.remove('rasa-go-pending');

        const overlay = overlayRef.current;
        if (immediate || !overlay) {
            timelineRef.current?.kill();
            onComplete();
            return;
        }

        try {
            timelineRef.current?.pause();
            gsap.to(overlay, {
                opacity: 0,
                scale: 1.02,
                duration: 0.6,
                ease: 'power2.inOut',
                onComplete: () => {
                    timelineRef.current?.kill();
                    onComplete();
                },
            });
        } catch {
            onComplete();
        }
    }, [onComplete]);

    useEffect(() => {
        const html = document.documentElement;
        const body = document.body;
        const prevHtmlOverflow = html.style.overflow;
        const prevBodyOverflow = body.style.overflow;
        html.style.overflow = 'hidden';
        body.style.overflow = 'hidden';

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                dismissOverlay(false);
            }
        };
        window.addEventListener('keydown', onKeyDown);

        return () => {
            html.style.overflow = prevHtmlOverflow;
            body.style.overflow = prevBodyOverflow;
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [dismissOverlay]);

    // Canvas celebratory 5-petal flowers + flower petals blast over the opened Grand Opening spread.
    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) return;
        let ctx: CanvasRenderingContext2D | null = null;
        try {
            ctx = canvas.getContext('2d');
        } catch {
            return;
        }
        if (!ctx) return;

        let width = window.innerWidth;
        let height = window.innerHeight;
        let rafId = 0;

        const resize = () => {
            width = window.innerWidth;
            height = window.innerHeight;
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            ctx?.setTransform(dpr, 0, 0, dpr, 0, 0);
        };
        resize();
        window.addEventListener('resize', resize);

        const particles: CelebrationParticle[] = Array.from({ length: width < 760 ? 18 : 28 }, () => ({
            x: Math.random() * width,
            y: Math.random() * height,
            vx: (Math.random() - 0.5) * 0.25,
            vy: 0.18 + Math.random() * 0.35,
            size: 2.2 + Math.random() * 2.8,
            rotation: Math.random() * Math.PI * 2,
            spin: (Math.random() - 0.5) * 0.025,
            tilt: Math.random() * Math.PI,
            tiltSpeed: 0.025 + Math.random() * 0.025,
            color: PETAL_COLORS[Math.floor(Math.random() * PETAL_COLORS.length)],
            alpha: 0.3 + Math.random() * 0.4,
            kind: 'sparkle',
        }));

        triggerBlastRef.current = (scale = 1) => {
            const originX = width * 0.5;
            const originY = height * 0.46;
            const burstCount = Math.round((width < 760 ? 85 : 150) * scale);
            for (let i = 0; i < burstCount; i++) {
                const angle = (Math.PI * 2 * i) / burstCount + (Math.random() - 0.5) * 0.35;
                const speed = ((width < 760 ? 4.5 : 6.8) + Math.random() * (width < 760 ? 8.2 : 11.2)) * (0.85 + Math.random() * 0.3);
                const kind: CelebrationParticle['kind'] = i % 6 === 0 ? 'flower' : (i % 5 === 0 ? 'sparkle' : 'petal');
                particles.push({
                    x: originX + (Math.random() - 0.5) * 32,
                    y: originY + (Math.random() - 0.5) * 28,
                    vx: Math.cos(angle) * speed,
                    vy: Math.sin(angle) * speed - 2.6,
                    size: kind === 'flower' ? 8.5 + Math.random() * 5 : (kind === 'petal' ? 7 + Math.random() * 8.5 : 2.4 + Math.random() * 2.5),
                    rotation: Math.random() * Math.PI * 2,
                    spin: (Math.random() - 0.5) * (kind === 'flower' ? 0.09 : 0.14),
                    tilt: Math.random() * Math.PI,
                    tiltSpeed: 0.045 + Math.random() * 0.065,
                    color: kind === 'flower'
                        ? FLOWER_COLORS[Math.floor(Math.random() * FLOWER_COLORS.length)]
                        : PETAL_COLORS[Math.floor(Math.random() * PETAL_COLORS.length)],
                    alpha: 0.95,
                    kind,
                });
            }
        };

        const render = () => {
            if (!ctx) return;
            ctx.clearRect(0, 0, width, height);

            for (let i = particles.length - 1; i >= 0; i--) {
                const p = particles[i];
                if (p.kind === 'flower') {
                    p.vx *= 0.98;
                    p.vy = p.vy * 0.98 + 0.1;
                    p.x += p.vx + Math.sin(p.tilt) * 0.55;
                    p.y += p.vy;
                    p.rotation += p.spin;
                    p.tilt += p.tiltSpeed;
                    p.alpha -= 0.0034;

                    if (p.alpha <= 0.02 || p.y > height + 40) {
                        particles.splice(i, 1);
                        continue;
                    }

                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.rotation);
                    ctx.globalAlpha = Math.max(0, p.alpha);
                    ctx.fillStyle = p.color;
                    for (let petal = 0; petal < 5; petal++) {
                        ctx.save();
                        ctx.rotate((Math.PI * 2 * petal) / 5);
                        ctx.beginPath();
                        ctx.ellipse(0, -p.size * 0.58, p.size * 0.34, p.size * 0.54, 0, 0, Math.PI * 2);
                        ctx.fill();
                        ctx.restore();
                    }
                    ctx.fillStyle = '#f5ca5c';
                    ctx.beginPath();
                    ctx.arc(0, 0, p.size * 0.24, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.restore();
                } else if (p.kind === 'petal') {
                    p.vx *= 0.982;
                    p.vy = p.vy * 0.982 + 0.105;
                    p.x += p.vx + Math.sin(p.tilt) * 0.65;
                    p.y += p.vy;
                    p.rotation += p.spin;
                    p.tilt += p.tiltSpeed;
                    p.alpha -= 0.0036;

                    if (p.alpha <= 0.02 || p.y > height + 40) {
                        particles.splice(i, 1);
                        continue;
                    }

                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.rotation);
                    ctx.scale(1, 0.45 + 0.55 * Math.abs(Math.cos(p.tilt)));
                    ctx.globalAlpha = Math.max(0, p.alpha);
                    ctx.fillStyle = p.color;
                    ctx.beginPath();
                    ctx.moveTo(0, -p.size);
                    ctx.bezierCurveTo(p.size * 0.85, -p.size * 0.4, p.size * 0.7, p.size * 0.65, 0, p.size);
                    ctx.bezierCurveTo(-p.size * 0.7, p.size * 0.65, -p.size * 0.85, -p.size * 0.4, 0, -p.size);
                    ctx.fill();
                    ctx.restore();
                } else {
                    p.x += p.vx;
                    p.y += p.vy;
                    p.tilt += p.tiltSpeed;
                    if (Math.abs(p.vx) > 0.7 || Math.abs(p.vy) > 0.7) {
                        p.vx *= 0.975;
                        p.vy = p.vy * 0.975 + 0.045;
                        p.alpha -= 0.0055;
                        if (p.alpha <= 0.02) {
                            particles.splice(i, 1);
                            continue;
                        }
                    } else {
                        if (p.y > height + 10) p.y = -10;
                        if (p.x < -10) p.x = width + 10;
                        if (p.x > width + 10) p.x = -10;
                    }

                    const twinkle = 0.45 + 0.55 * Math.sin(p.tilt);
                    const grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.size * 2.4);
                    grad.addColorStop(0, `rgba(255, 245, 214, ${p.alpha * twinkle})`);
                    grad.addColorStop(0.5, `rgba(218, 173, 72, ${p.alpha * twinkle * 0.65})`);
                    grad.addColorStop(1, 'rgba(218, 173, 72, 0)');
                    ctx.fillStyle = grad;
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.size * 2.4, 0, Math.PI * 2);
                    ctx.fill();
                }
            }

            rafId = window.requestAnimationFrame(render);
        };
        rafId = window.requestAnimationFrame(render);

        return () => {
            window.cancelAnimationFrame(rafId);
            window.removeEventListener('resize', resize);
        };
    }, []);

    // Choreography:
    // 1) 0.0s - 0.75s: Show Royal Red hardcover theme cleanly
    // 2) 0.75s - 2.65s: Single slow, smooth page turn (1.9s) opening the book spread
    // 3) 2.2s - 3.0s: Reveal "GRAND OPENING" + smaller serif "RASA Ebooks" + logo + CTA
    // 4) 2.35s & 2.75s: Immediate flowers & petals blast right over the opened Grand Opening page
    useEffect(() => {
        const failsafeTimer = window.setTimeout(() => {
            dismissOverlay(false);
        }, 9500);

        let ctx: gsap.Context | null = null;
        try {
            ctx = gsap.context(() => {
                gsap.set(
                    [kickerRef.current, logoWrapRef.current, titleRef.current, subtitleRef.current, ruleRef.current, taglineRef.current, ctaRef.current],
                    { autoAlpha: 0, y: 14 },
                );
                gsap.set(logoWrapRef.current, { scale: 0.9, y: 10 });
                gsap.set(ruleRef.current, { scaleX: 0.25 });
                gsap.set(ctaRef.current, { scale: 0.94, y: 12 });
                gsap.set(spreadRef.current, { scale: 0.97, autoAlpha: 0.92 });
                gsap.set(frontCoverRef.current, { rotationY: 0, autoAlpha: 1 });
                gsap.set(glowRef.current, { scale: 0.7, opacity: 0.2 });
                gsap.set(sealRef.current, { scale: 0.96, autoAlpha: 1 });

                const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
                timelineRef.current = tl;

                // 0.0s - 0.75s: Closed Royal Red book theme shown first
                tl.to(sealRef.current, { scale: 1.04, duration: 0.55, ease: 'sine.inOut' }, 0.15);
                tl.to(glowRef.current, { scale: 1.05, opacity: 0.48, duration: 0.55, ease: 'sine.out' }, 0.15);

                // 0.75s - 2.65s: Single slow, smooth 3D page turn (1.9s)
                tl.to(frontCoverRef.current, {
                    rotationY: -176,
                    duration: 1.9,
                    ease: 'power2.inOut',
                }, 0.75);
                tl.to(frontCoverRef.current, {
                    autoAlpha: 0,
                    duration: 0.4,
                    ease: 'power1.out',
                }, 2.25);

                tl.to(spreadRef.current, {
                    scale: 1,
                    autoAlpha: 1,
                    duration: 1.4,
                    ease: 'power3.out',
                }, 1.35);

                // 2.1s - 3.1s: Reveal "GRAND OPENING" & refined small serif "RASA Ebooks" heading
                tl.to(kickerRef.current, { autoAlpha: 1, y: 0, duration: 0.45 }, 2.1);
                tl.to(logoWrapRef.current, { autoAlpha: 1, scale: 1, y: 0, duration: 0.65, ease: 'power3.out' }, 2.22);
                tl.to(titleRef.current, { autoAlpha: 1, y: 0, duration: 0.5 }, 2.38);
                tl.to(subtitleRef.current, { autoAlpha: 1, y: 0, duration: 0.45 }, 2.55);
                tl.to(ruleRef.current, { autoAlpha: 1, scaleX: 1, y: 0, duration: 0.4 }, 2.7);
                tl.to(taglineRef.current, { autoAlpha: 1, y: 0, duration: 0.45 }, 2.85);

                // Immediate flowers & petals blast right over the opened Grand Opening · RASA Ebooks screen
                tl.call(() => {
                    triggerBlastRef.current?.(1);
                }, undefined, 2.35);
                tl.to(glowRef.current, { scale: 1.8, opacity: 0.85, duration: 0.55, ease: 'power2.out' }, 2.35);
                tl.call(() => {
                    triggerBlastRef.current?.(0.75);
                }, undefined, 2.75);
                tl.to(glowRef.current, { scale: 1.25, opacity: 0.45, duration: 1.1, ease: 'sine.out' }, 3.05);

                // 3.1s: Show ENTER WEBSITE CTA button, then smoothly enter site at ~7.2s
                tl.to(ctaRef.current, { autoAlpha: 1, scale: 1, y: 0, duration: 0.5, ease: 'back.out(1.25)' }, 3.1);
                tl.call(() => {
                    dismissOverlay(false);
                }, undefined, 7.2);
            }, overlayRef);
        } catch {
            dismissOverlay(true);
        }

        return () => {
            window.clearTimeout(failsafeTimer);
            timelineRef.current?.kill();
            ctx?.revert();
        };
    }, [dismissOverlay]);

    return (
        <div
            ref={overlayRef}
            className="go-overlay"
            role="dialog"
            aria-modal="true"
            aria-label="RASA Research and eBooks Grand Opening"
        >
            <button
                type="button"
                className="go-skip-btn"
                onClick={() => dismissOverlay(false)}
                aria-label="Skip opening animation and enter website"
            >
                <span>Skip Intro</span>
                <X size={14} aria-hidden="true" />
            </button>

            <div className="go-stage">
                <div ref={glowRef} className="go-radial-burst" aria-hidden="true" />
                <canvas ref={canvasRef} className="go-sparkles-canvas" aria-hidden="true" />

                <div className="go-book-shell">
                    {/* Open Official Book Spread Revealed After Single Slow Page Turn */}
                    <div ref={spreadRef} className="go-book-spread">
                        <div className="go-book-spine-shadow" aria-hidden="true" />
                        <div className="go-book-page-inner">
                            <p ref={kickerRef} className="go-welcome-kicker">GRAND OPENING</p>

                            <div ref={logoWrapRef} className="go-logo-wrap">
                                <div className="go-logo-frame">
                                    <div className="go-logo-mat">
                                        {logoFailed ? (
                                            <span className="go-logo-fallback">RASA</span>
                                        ) : (
                                            <picture>
                                                <source srcSet={logoWebp} type="image/webp" />
                                                <img
                                                    className="go-logo-img"
                                                    src={logoFallback}
                                                    alt="RASA Ebooks Logo"
                                                    width={116}
                                                    height={116}
                                                    loading="eager"
                                                    decoding="sync"
                                                    onError={() => setLogoFailed(true)}
                                                />
                                            </picture>
                                        )}
                                    </div>
                                </div>
                            </div>

                            <h2 ref={titleRef} className="go-brand-title">RASA Ebooks</h2>
                            <p ref={subtitleRef} className="go-brand-subtitle">A World of Research &amp; Knowledge</p>
                            <div ref={ruleRef} className="go-ornament-rule" aria-hidden="true">
                                <span />
                                <span className="go-ornament-diamond" />
                                <span />
                            </div>
                            <p ref={taglineRef} className="go-welcome-tagline">
                                Open-Access Monographs, Scholarly Books &amp; Global Research
                            </p>

                            <div ref={ctaRef} className="go-cta-wrap">
                                <button
                                    type="button"
                                    className="go-enter-btn"
                                    onClick={() => dismissOverlay(false)}
                                >
                                    <span>ENTER WEBSITE</span>
                                    <ArrowRight size={16} aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </div>

                    {/* 3D Royal Crimson Hardcover Cover Shown First & Slowly Turns Like a Book Page */}
                    <div ref={frontCoverRef} className="go-book-cover" aria-hidden="true">
                        <div className="go-book-cover-spine" />
                        <div className="go-book-cover-border">
                            <span className="go-cover-top-label">OPEN ACCESS ACADEMIC PUBLISHING</span>
                            <div ref={sealRef} className="go-cover-seal">
                                <span>RASA</span>
                                <small>EBOOKS</small>
                            </div>
                            <span className="go-cover-bottom-label">INAUGURAL DIGITAL EDITION</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
