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

function CornerFiligree({ className }: { className: string }) {
    return (
        <svg className={`go-corner ${className}`} viewBox="0 0 180 180" fill="none" aria-hidden="true">
            <path d="M12 160 C14 96, 18 46, 46 26 C64 14, 108 14, 162 12" stroke="currentColor" strokeWidth="1.4" strokeOpacity="0.65" />
            <path d="M22 132 C24 88, 28 54, 52 38 C70 26, 98 24, 134 22" stroke="currentColor" strokeWidth="0.9" strokeOpacity="0.45" />
            <path d="M48 34 C58 22, 74 20, 82 28 C72 34, 58 38, 48 34 Z" fill="currentColor" fillOpacity="0.34" />
            <path d="M34 48 C22 58, 20 74, 28 82 C34 72, 38 58, 34 48 Z" fill="currentColor" fillOpacity="0.34" />
            <path d="M76 28 C88 18, 104 18, 112 24 C102 30, 88 32, 76 28 Z" fill="currentColor" fillOpacity="0.25" />
            <path d="M28 76 C18 88, 18 104, 24 112 C30 102, 32 88, 28 76 Z" fill="currentColor" fillOpacity="0.25" />
            <circle cx="38" cy="38" r="5" stroke="currentColor" strokeWidth="1.2" fill="#fbf3dc" />
            <circle cx="38" cy="38" r="2" fill="currentColor" />
            <circle cx="122" cy="18" r="2.2" fill="currentColor" fillOpacity="0.6" />
            <circle cx="18" cy="122" r="2.2" fill="currentColor" fillOpacity="0.6" />
        </svg>
    );
}

function CurtainTassel({ side }: { side: 'left' | 'right' }) {
    const isLeft = side === 'left';
    return (
        <svg className="go-tassel-wrap" viewBox="0 0 120 170" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id={`go-gold-${side}`} x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stopColor="#fbe9b6" />
                    <stop offset="48%" stopColor="#cf9f3c" />
                    <stop offset="100%" stopColor="#896018" />
                </linearGradient>
            </defs>
            <path
                d={isLeft ? 'M6 12 C42 28, 76 48, 92 78' : 'M114 12 C78 28, 44 48, 28 78'}
                stroke={`url(#go-gold-${side})`}
                strokeWidth="7"
                strokeLinecap="round"
            />
            <path
                d={isLeft ? 'M6 12 C42 28, 76 48, 92 78' : 'M114 12 C78 28, 44 48, 28 78'}
                stroke="#fff2c8"
                strokeWidth="1.5"
                strokeDasharray="4 6"
                strokeLinecap="round"
            />
            <circle cx={isLeft ? 92 : 28} cy="82" r="9" fill={`url(#go-gold-${side})`} />
            <path
                d={isLeft ? 'M84 90 L100 90 L107 156 Q92 164 77 156 Z' : 'M20 90 L36 90 L43 156 Q28 164 13 156 Z'}
                fill={`url(#go-gold-${side})`}
            />
            <line x1={isLeft ? 88 : 24} y1="95" x2={isLeft ? 85 : 21} y2="155" stroke="#744e0f" strokeWidth="1.2" />
            <line x1={isLeft ? 92 : 28} y1="95" x2={isLeft ? 92 : 28} y2="158" stroke="#744e0f" strokeWidth="1.2" />
            <line x1={isLeft ? 96 : 32} y1="95" x2={isLeft ? 99 : 35} y2="155" stroke="#744e0f" strokeWidth="1.2" />
        </svg>
    );
}

export function GrandOpening({ logoWebp, logoFallback, onComplete }: GrandOpeningProps) {
    const overlayRef = useRef<HTMLDivElement | null>(null);
    const stageRef = useRef<HTMLDivElement | null>(null);
    const leftCurtainRef = useRef<HTMLDivElement | null>(null);
    const rightCurtainRef = useRef<HTMLDivElement | null>(null);
    const seamGlowRef = useRef<HTMLDivElement | null>(null);
    const valanceRef = useRef<HTMLDivElement | null>(null);
    const logoWrapRef = useRef<HTMLDivElement | null>(null);
    const logoHaloRef = useRef<HTMLDivElement | null>(null);
    const titleRef = useRef<HTMLHeadingElement | null>(null);
    const subtitleRef = useRef<HTMLParagraphElement | null>(null);
    const ruleRef = useRef<HTMLDivElement | null>(null);
    const kickerRef = useRef<HTMLParagraphElement | null>(null);
    const taglineRef = useRef<HTMLParagraphElement | null>(null);
    const ctaRef = useRef<HTMLDivElement | null>(null);
    const canvasRef = useRef<HTMLCanvasElement | null>(null);
    const timelineRef = useRef<gsap.core.Timeline | null>(null);
    const floatTweensRef = useRef<gsap.core.Tween[]>([]);
    const closingRef = useRef(false);
    const [logoFailed, setLogoFailed] = useState(false);

    const dismissOverlay = useCallback((immediate = false) => {
        if (closingRef.current) return;
        closingRef.current = true;
        markIntroSeen();

        const overlay = overlayRef.current;
        if (immediate || !overlay) {
            timelineRef.current?.kill();
            floatTweensRef.current.forEach((tween) => tween.kill());
            onComplete();
            return;
        }

        try {
            timelineRef.current?.pause();
            gsap.to(overlay, {
                opacity: 0,
                scale: 1.025,
                duration: 0.65,
                ease: 'power2.inOut',
                onComplete: () => {
                    timelineRef.current?.kill();
                    floatTweensRef.current.forEach((tween) => tween.kill());
                    onComplete();
                },
            });
        } catch {
            onComplete();
        }
    }, [onComplete]);

    // Lock background scrolling while inauguration overlay is open.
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

    // Lightweight golden sparkle canvas particle system.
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

        const count = width < 760 ? 28 : 52;
        const sparkles: Sparkle[] = Array.from({ length: count }, () => ({
            x: Math.random() * width,
            y: Math.random() * height,
            radius: 1 + Math.random() * 2.2,
            vx: (Math.random() - 0.5) * 0.24,
            vy: -0.18 - Math.random() * 0.35,
            alpha: 0.25 + Math.random() * 0.55,
            phase: Math.random() * Math.PI * 2,
            speed: 0.02 + Math.random() * 0.03,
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

                const twinkle = 0.45 + 0.55 * Math.sin(s.phase);
                const glowRadius = s.radius * 3.4;
                const grad = ctx.createRadialGradient(s.x, s.y, 0, s.x, s.y, glowRadius);
                grad.addColorStop(0, `rgba(255, 248, 224, ${s.alpha * twinkle})`);
                grad.addColorStop(0.45, `rgba(218, 173, 72, ${s.alpha * twinkle * 0.72})`);
                grad.addColorStop(1, 'rgba(218, 173, 72, 0)');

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

    // GSAP Master Choreography (5-6 seconds + smooth completion fallback).
    useEffect(() => {
        const failsafeTimer = window.setTimeout(() => {
            dismissOverlay(false);
        }, 9500);

        let ctx: gsap.Context | null = null;
        try {
            ctx = gsap.context(() => {
                const leftPleats = leftCurtainRef.current?.querySelectorAll('.go-pleat') ?? [];
                const rightPleats = rightCurtainRef.current?.querySelectorAll('.go-pleat') ?? [];
                const leftTassel = leftCurtainRef.current?.querySelector('.go-tassel-wrap');
                const rightTassel = rightCurtainRef.current?.querySelector('.go-tassel-wrap');
                const corners = stageRef.current?.querySelectorAll('.go-corner') ?? [];

                gsap.set([logoWrapRef.current, titleRef.current, subtitleRef.current, ruleRef.current, kickerRef.current, taglineRef.current, ctaRef.current], {
                    autoAlpha: 0,
                    y: 22,
                });
                gsap.set(logoWrapRef.current, { scale: 0.88, y: 14 });
                gsap.set(logoHaloRef.current, { scale: 0.75, opacity: 0.15 });
                gsap.set(ruleRef.current, { scaleX: 0.2 });
                gsap.set(ctaRef.current, { scale: 0.94, y: 18 });
                gsap.set(corners, { autoAlpha: 0, scale: 0.9 });
                gsap.set(seamGlowRef.current, { opacity: 0.12 });

                const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
                timelineRef.current = tl;

                // 0.0s - 1.0s: Closed burgundy velvet curtains with golden seam anticipation
                tl.to(seamGlowRef.current, {
                    opacity: 0.9,
                    scaleX: 1.8,
                    duration: 0.7,
                    ease: 'sine.inOut',
                }, 0.3);

                // 1.0s - 3.5s: Curtains part in opposite directions with 3D fabric depth
                tl.to(leftCurtainRef.current, {
                    xPercent: -94,
                    rotationY: 22,
                    scaleX: 0.56,
                    skewY: 2.5,
                    duration: 2.5,
                    ease: 'power3.inOut',
                }, 1.0);
                tl.to(rightCurtainRef.current, {
                    xPercent: 94,
                    rotationY: -22,
                    scaleX: 0.56,
                    skewY: -2.5,
                    duration: 2.5,
                    ease: 'power3.inOut',
                }, 1.0);
                tl.to(leftPleats, {
                    scaleX: 0.76,
                    duration: 2.5,
                    stagger: { each: 0.04, from: 'end' },
                    ease: 'power2.inOut',
                }, 1.0);
                tl.to(rightPleats, {
                    scaleX: 0.76,
                    duration: 2.5,
                    stagger: { each: 0.04, from: 'start' },
                    ease: 'power2.inOut',
                }, 1.0);
                if (leftTassel) {
                    tl.to(leftTassel, { rotation: -12, duration: 1.8, ease: 'sine.inOut' }, 1.0);
                }
                if (rightTassel) {
                    tl.to(rightTassel, { rotation: 12, duration: 1.8, ease: 'sine.inOut' }, 1.0);
                }
                tl.to(seamGlowRef.current, { opacity: 0, duration: 0.7, ease: 'power2.out' }, 1.15);
                tl.to(valanceRef.current, { yPercent: -16, duration: 1.6, ease: 'power2.inOut' }, 1.6);

                // Stage florals illuminate as curtains open
                tl.to(corners, { autoAlpha: 0.76, scale: 1, duration: 1.1, stagger: 0.08, ease: 'power2.out' }, 2.3);

                // 3.5s - 4.5s: Illuminate & reveal original RASA logo with golden aura
                tl.to(logoWrapRef.current, {
                    autoAlpha: 1,
                    scale: 1,
                    y: 0,
                    duration: 1.0,
                    ease: 'power3.out',
                }, 3.5);
                tl.to(logoHaloRef.current, {
                    scale: 1.15,
                    opacity: 0.95,
                    duration: 1.0,
                    ease: 'sine.out',
                }, 3.5);

                // 4.5s - 5.5s: Reveal luxury welcome typography
                tl.to(titleRef.current, { autoAlpha: 1, y: 0, duration: 0.55 }, 4.5);
                tl.to(subtitleRef.current, { autoAlpha: 1, y: 0, duration: 0.5 }, 4.72);
                tl.to(ruleRef.current, { autoAlpha: 1, scaleX: 1, y: 0, duration: 0.45 }, 4.92);
                tl.to(kickerRef.current, { autoAlpha: 1, y: 0, duration: 0.45 }, 5.05);
                tl.to(taglineRef.current, { autoAlpha: 1, y: 0, duration: 0.5 }, 5.22);

                // Final (~5.5s - 5.9s): Show ENTER WEBSITE CTA button, then smoothly reveal site after ceremonial beat
                tl.to(ctaRef.current, {
                    autoAlpha: 1,
                    scale: 1,
                    y: 0,
                    duration: 0.5,
                    ease: 'back.out(1.4)',
                }, 5.5);

                tl.call(() => {
                    dismissOverlay(false);
                }, undefined, 8.2);
            }, overlayRef);
        } catch {
            dismissOverlay(true);
        }

        return () => {
            window.clearTimeout(failsafeTimer);
            floatTweensRef.current.forEach((tween) => tween.kill());
            floatTweensRef.current = [];
            timelineRef.current?.kill();
            ctx?.revert();
        };
    }, [dismissOverlay]);

    const pleats = Array.from({ length: 8 });
    const swags = Array.from({ length: 8 });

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

            <div ref={stageRef} className="go-stage">
                <div className="go-spotlight" aria-hidden="true" />
                <div className="go-proscenium-frame" aria-hidden="true" />
                <canvas ref={canvasRef} className="go-sparkles-canvas" aria-hidden="true" />

                <CornerFiligree className="go-corner--tl" />
                <CornerFiligree className="go-corner--tr" />
                <CornerFiligree className="go-corner--bl" />
                <CornerFiligree className="go-corner--br" />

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
                                            alt="RASA Research and eBooks Logo"
                                            width={160}
                                            height={160}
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
                        <h2 ref={titleRef} className="go-brand-title">RASA</h2>
                        <p ref={subtitleRef} className="go-brand-subtitle">A World of Research &amp; Knowledge</p>
                        <div ref={ruleRef} className="go-ornament-rule" aria-hidden="true">
                            <span />
                            <span className="go-ornament-diamond" />
                            <span />
                        </div>
                        <p ref={kickerRef} className="go-welcome-kicker">WELCOME TO RASA</p>
                        <p ref={taglineRef} className="go-welcome-tagline">Your Gateway to Research &amp; eBooks</p>

                        <div ref={ctaRef} className="go-cta-wrap">
                            <button
                                type="button"
                                className="go-enter-btn"
                                onClick={() => dismissOverlay(false)}
                            >
                                <span>ENTER WEBSITE</span>
                                <ArrowRight size={17} aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div className="go-curtains-layer" aria-hidden="true">
                <div ref={seamGlowRef} className="go-seam-glow" />

                <div ref={leftCurtainRef} className="go-curtain go-curtain--left">
                    <div className="go-pleats">
                        {pleats.map((_, index) => (
                            <div key={index} className="go-pleat" />
                        ))}
                    </div>
                    <div className="go-velvet-sheen" />
                    <div className="go-curtain-trim" />
                    <CurtainTassel side="left" />
                </div>

                <div ref={rightCurtainRef} className="go-curtain go-curtain--right">
                    <div className="go-pleats">
                        {pleats.map((_, index) => (
                            <div key={index} className="go-pleat" />
                        ))}
                    </div>
                    <div className="go-velvet-sheen" />
                    <div className="go-curtain-trim" />
                    <CurtainTassel side="right" />
                </div>

                <div ref={valanceRef} className="go-valance">
                    {swags.map((_, index) => (
                        <div key={index} className="go-valance-swag" />
                    ))}
                </div>
            </div>
        </div>
    );
}
