// Animation GSAP du logo Gaudev : entrée + survol.
// Le SVG doit être intégré EN LIGNE dans la page (pas via <img>) pour que GSAP puisse atteindre ses tracés.
import { gsap } from "gsap";

/**
 * @param target         élément <svg> ou sélecteur CSS
 * @param options.intro  "load" (défaut : au chargement) | "inview" (quand le logo apparaît à l'écran, une fois) | "none"
 * @param options.hover  true (défaut) : survol de la souris, appareils avec souris uniquement.
 *                       Comme l'exemple Filament : « Gau » et « dev » s'écartent et des chevrons < > se dessinent autour
 *                       de « dev ». L'état dure tant que la souris reste dessus, puis se referme en sens inverse.
 * @returns { intro, hover, replay, destroy }, ou null si le logo est introuvable ou si « réduire les animations » est activé
 */
export function animateGaudevLogo(target, { intro = "load", hover = true } = {}) {
  const svg = typeof target === "string" ? document.querySelector(target) : target;
  if (!svg) return null;
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return null;

  const tile = svg.querySelectorAll(".gv-tile");
  const ring = svg.querySelector(".gv-ring");
  const stem = svg.querySelectorAll(".gv-stem");
  const bar = svg.querySelectorAll(".gv-bar");
  const letters = svg.querySelectorAll(".gv-letter");
  const cleanups = [];
  let afterIntro = null;
  let introFrame = null;

  // ---------- ENTRÉE ----------
  let introTl = null;
  if (intro !== "none") {
    const len = ring ? ring.getTotalLength() : 0;
    introTl = gsap.timeline({
      paused: true,
      defaults: { ease: "power3.out" },
      onComplete: () => afterIntro && afterIntro(),
    });
    if (tile.length) {                                   // la tuile se pose en tournant légèrement
      introTl.fromTo(tile, { scale: 0.92, rotate: -3, opacity: 0, transformOrigin: "50% 50%" },
        { scale: 1, rotate: 0, opacity: 1, duration: 0.55 }, 0);
    }
    if (ring) {                                          // l'anneau du G se dessine
      introTl.fromTo(ring, { strokeDasharray: len, strokeDashoffset: len },
        { strokeDashoffset: 0, duration: 0.75, ease: "power2.inOut", onComplete: () => { ring.style.strokeDasharray = "none"; } }, 0.1);
    }
    introTl
      .fromTo(stem, { scaleY: 0, transformOrigin: "50% 100%" }, { scaleY: 1, duration: 0.22 }, 0.62)
      .fromTo(bar, { scaleX: 0, transformOrigin: "100% 50%" },
        { scaleX: 1, duration: 0.35, ease: "power2.out" }, 0.72)
      .fromTo(letters, { yPercent: 110, rotate: 4, transformOrigin: "0% 100%" },
        { yPercent: 0, rotate: 0, duration: 0.62, ease: "power3.out", stagger: 0.035 }, 0.32);
    if (intro === "load") {
      introFrame = window.requestAnimationFrame(() => {
        introFrame = null;
        introTl?.play(0);
      });
      cleanups.push(() => {
        if (introFrame !== null) {
          window.cancelAnimationFrame(introFrame);
          introFrame = null;
        }
      });
    }
    if (intro === "inview") {
      const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { introTl.play(0); io.disconnect(); } }, { threshold: 0.4 });
      io.observe(svg);
      cleanups.push(() => io.disconnect());
    }
  }

  // ---------- SURVOL (souris uniquement) : un état qui s'ouvre et se referme ----------
  let hoverTl = null;
  if (hover && window.matchMedia("(hover: hover) and (pointer: fine)").matches) {
    const shift = Number(svg.dataset.gvShift) || 32;      // écartement entre « Gau » et « dev » (unités du SVG)
    const gau = svg.querySelectorAll(".gv-w1");
    const dev = svg.querySelectorAll(".gv-w2");
    const tags = svg.querySelectorAll(".gv-tag");          // les chevrons < et >
    hoverTl = gsap.timeline({ paused: true, defaults: { ease: "power2.out", duration: 0.3 } });
    hoverTl.to(gau, { x: -shift / 2 }, 0).to(dev, { x: shift / 2 }, 0);   // les lettres s'écartent
    tags.forEach((tag, i) => {                                            // les chevrons se dessinent
      const len = tag.getTotalLength();
      gsap.set(tag, { strokeDasharray: len, strokeDashoffset: len });
      hoverTl.to(tag, { strokeDashoffset: 0, opacity: 1, duration: 0.3 }, 0.04 + i * 0.04);
    });
    const zone = svg.closest("a") || svg;                  // survol sur tout le lien si le logo est dans un <a>
    let pending = false;
    const onEnter = () => {
      if (introTl && (introTl.isActive() || introTl.progress() === 0)) { pending = true; return; }
      hoverTl.play();
    };
    const onLeave = () => { pending = false; hoverTl.reverse(); };          // se referme en sens inverse
    afterIntro = () => { if (pending && zone.matches(":hover")) hoverTl.play(); pending = false; };
    zone.addEventListener("mouseenter", onEnter);
    zone.addEventListener("mouseleave", onLeave);
    cleanups.push(() => { zone.removeEventListener("mouseenter", onEnter); zone.removeEventListener("mouseleave", onLeave); });
  }

  return {
    intro: introTl,
    hover: hoverTl,
    replay: () => introTl && introTl.restart(),
    destroy: () => { cleanups.forEach((f) => f()); introTl && introTl.kill(); hoverTl && hoverTl.kill(); },
  };
}
