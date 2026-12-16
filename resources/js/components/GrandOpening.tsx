import React, { useCallback, useEffect, useRef, useState } from 'react';
import { ArrowRight, X } from 'lucide-react';
import gsap from 'gsap';
import '../../css/grand-opening.css';

const SESSION_STORAGE_KEY = 'rasa_grand_opening_seen';

type GrandOpeningProps = {
    logoWebp: string;
    logoFallback: string;
    onComplete: () => void;
};

type Sparkle = {
    x: number;
    y: number;
    radius: number;
    vx: number;
    vy: number;
    alpha: number;
    phase: number;
    speed: number;
};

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
    const stageRef = useRef<HTMLDivElement | null>(null);
    const leftGateRef = useRef<HTMLDivElement | null>(null);
    const rightGateRef = useRef<HTMLDivElement | null>(null);
    const seamLineRef = useRef<HTMLDivElement | null>(null);
    const sealRef = useRef<HTMLDivElement | null>(null);
    const frameRef = useRef<HTMLDivElement | null>(null);
    const logoWrapRef = useRef<HTMLDivElement | null>(null);
    const logoHaloRef = useRef<HTMLDivElement | null>(null);
    const kickerRef = useRef<HTMLParagraphElement | null>(null);
    const titleRef = useRef<HTMLHeadingElement | null>(null);
    const subtitleRef = useRef<HTMLParagraphElement | null>(null);
    const ruleRef = useRef<HTMLDivElement | null>(null);
    const taglineRef = useRef<HTMLParagraphElement | null>(null);
    const ctaRef = useRef<HTMLDivElement | null>(null);
    const canvasRef = useRef<HTMLCanvasElement | null>(null);
    const timelineRef = useRef<gsap.core.Timeline | null>(null);
    const closingRef = useRef(false);
    const [logoFailed, setLogoFailed] = useState(false);

    const dismissOverlay = useCallback((immediate = false) => {
        if (closingRef.current) return;
        closingRef.current = true;
        markIntroSeen();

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
                scale: 1.015,
                duration: 0.55,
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

        const count = width < 760 ? 22 : 42;
        const sparkles: Sparkle[] = Array.from({ length: count }, () => ({
            x: Math.random() * width,
            y: Math.random() * height,
            radius: 0.8 + Math.random() * 1.6,
            vx: (Math.random() - 0.5) * 0.18,
            vy: -0.14 - Math.random() * 0.25,
            alpha: 0.2 + Math.random() * 0.45,
            phase: Math.random() * Math.PI * 2,
            speed: 0.015 + Math.random() * 0.025,
        }));

        const render = () => {
            if (!ctx) return;
            ctx.clearRect(0, 0, width, height);
            for (const s of sparkles) {
                s.x += s.vx;
                s.y += s.vy;
                s.phase += s.speed;

                if (s.y < -10) s.y = height + 10;
                if (s.x < -10) s.x = width + 10;
                if (s.x > width + 10) s.x = -10;

                const twinkle = 0.4 + 0.6 * Math.sin(s.phase);
                const glowRadius = s.radius * 3.2;
                const grad = ctx.createRadialGradient(s.x, s.y, 0, s.x, s.y, glowRadius);
                grad.addColorStop(0, `rgba(250, 243, 211, ${s.alpha * twinkle})`);
                grad.addColorStop(0.5, `rgba(212, 175, 55, ${s.alpha * twinkle * 0.65})`);
                grad.addColorStop(1, 'rgba(212, 175, 55, 0)');

                ctx.fillStyle = grad;
                ctx.beginPath();
                ctx.arc(s.x, s.y, glowRadius, 0, Math.PI * 2);
                ctx.fill();
            }
            rafId = window.requestAnimationFrame(render);
        };
        rafId = window.requestAnimationFrame(render);

        return () => {
            window.cancelAnimationFrame(rafId);
            window.removeEventListener('resize', resize);
        };
    }, []);

    useEffect(() => {
        const failsafeTimer = window.setTimeout(() => {
            dismissOverlay(false);
        }, 8000);

        let ctx: gsap.Context | null = null;
        try {
            ctx = gsap.context(() => {
                gsap.set(
                    [logoWrapRef.current, kickerRef.current, titleRef.current, subtitleRef.current, ruleRef.current, taglineRef.current, ctaRef.current],
                    { autoAlpha: 0, y: 18 },
                );
                gsap.set(logoWrapRef.current, { scale: 0.9, y: 12 });
                gsap.set(logoHaloRef.current, { scale: 0.72, opacity: 0 });
                gsap.set(ruleRef.current, { scaleX: 0.25 });
                gsap.set(ctaRef.current, { scale: 0.96, y: 14 });
                gsap.set(frameRef.current, { autoAlpha: 0, scale: 0.985 });
                gsap.set(seamLineRef.current, { scaleY: 0.6, opacity: 0.4 });
                gsap.set(sealRef.current, { scale: 0.92, autoAlpha: 0.9 });

                const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
                timelineRef.current = tl;

                // 0.0s - 0.6s: Gold seam illumination & medallion seal focus
                tl.to(seamLineRef.current, { scaleY: 1, opacity: 1, duration: 0.55, ease: 'power2.out' }, 0.1);
                tl.to(sealRef.current, { scale: 1, autoAlpha: 1, duration: 0.5, ease: 'power2.out' }, 0.1);

                // 0.65s - 2.0s: Architectural navy-gold folio panels glide smoothly apart
                tl.to(sealRef.current, { scale: 1.15, autoAlpha: 0, duration: 0.45, ease: 'power2.in' }, 0.65);
                tl.to(seamLineRef.current, { opacity: 0, duration: 0.4, ease: 'power2.out' }, 0.7);
                tl.to(leftGateRef.current, { xPercent: -102, duration: 1.35, ease: 'power4.inOut' }, 0.75);
                tl.to(rightGateRef.current, { xPercent: 102, duration: 1.35, ease: 'power4.inOut' }, 0.75);
                tl.to(frameRef.current, { autoAlpha: 1, scale: 1, duration: 0.9, ease: 'power2.out' }, 1.25);

                // 1.5s - 2.3s: Reveal untouched official RASA emblem medallion
                tl.to(logoWrapRef.current, { autoAlpha: 1, scale: 1, y: 0, duration: 0.85, ease: 'power3.out' }, 1.5);
                tl.to(logoHaloRef.current, { scale: 1.12, opacity: 0.85, duration: 0.9, ease: 'sine.out' }, 1.5);

                // 2.0s - 3.1s: Reveal editorial serif typography
                tl.to(kickerRef.current, { autoAlpha: 1, y: 0, duration: 0.45 }, 1.95);
                tl.to(titleRef.current, { autoAlpha: 1, y: 0, duration: 0.55 }, 2.1);
                tl.to(subtitleRef.current, { autoAlpha: 1, y: 0, duration: 0.5 }, 2.3);
                tl.to(ruleRef.current, { autoAlpha: 1, scaleX: 1, y: 0, duration: 0.45 }, 2.48);
                tl.to(taglineRef.current, { autoAlpha: 1, y: 0, duration: 0.45 }, 2.65);

                // 2.9s: Show ENTER WEBSITE CTA button, then smoothly reveal homepage at ~6.0s
                tl.to(ctaRef.current, { autoAlpha: 1, scale: 1, y: 0, duration: 0.5, ease: 'back.out(1.25)' }, 2.9);
                tl.call(() => {
                    dismissOverlay(false);
                }, undefined, 6.1);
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
            aria-label="RASA Ebooks Welcome Introduction"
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

            <div ref={stageRef} className="go-stage">
                <div className="go-ambient-glow" aria-hidden="true" />
                <div ref={frameRef} className="go-arch-frame" aria-hidden="true">
                    <span className="go-bracket go-bracket--tl" />
                    <span className="go-bracket go-bracket--tr" />
                    <span className="go-bracket go-bracket--bl" />
                    <span className="go-bracket go-bracket--br" />
                </div>
                <canvas ref={canvasRef} className="go-sparkles-canvas" aria-hidden="true" />

                <div className="go-center">
                    <div ref={logoWrapRef} className="go-logo-wrap">
                        <div ref={logoHaloRef} className="go-logo-halo" aria-hidden="true" />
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
                                            width={148}
                                            height={148}
                                            loading="eager"
                                            decoding="sync"
                                            onError={() => setLogoFailed(true)}
                                        />
                                    </picture>
                                )}
                            </div>
                        </div>
                    </div>

                    <div className="go-welcome-block">
                        <p ref={kickerRef} className="go-welcome-kicker">OPEN ACCESS ACADEMIC PRESS</p>
                        <h2 ref={titleRef} className="go-brand-title">RASA Ebooks</h2>
                        <p ref={subtitleRef} className="go-brand-subtitle">A World of Research &amp; Knowledge</p>
                        <div ref={ruleRef} className="go-ornament-rule" aria-hidden="true">
                            <span />
                            <span className="go-ornament-diamond" />
                            <span />
                        </div>
                        <p ref={taglineRef} className="go-welcome-tagline">
                            Welcome to RASA · Peer-Reviewed Monographs, Scholarly Books &amp; Global Research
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
            </div>

            <div className="go-gates-layer" aria-hidden="true">
                <div ref={leftGateRef} className="go-gate go-gate--left">
                    <div className="go-gate-trim" />
                </div>
                <div ref={rightGateRef} className="go-gate go-gate--right">
                    <div className="go-gate-trim" />
                </div>
                <div ref={seamLineRef} className="go-seam-line" />
                <div ref={sealRef} className="go-center-seal">
                    <span>RASA</span>
                    <small>EBOOKS</small>
                </div>
            </div>
        </div>
    );
}
