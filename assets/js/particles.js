// assets/js/particles.js
// Gold particle canvas system for hero section

class ParticleSystem {
    constructor(canvasId) {
        this.canvas = document.getElementById(canvasId);
        if (!this.canvas) return;
        this.ctx = this.canvas.getContext('2d');
        this.particles = [];
        this.dustParticles = [];
        this.mouse = { x: window.innerWidth / 2, y: window.innerHeight / 2 };
        this.animId = null;
        this.init();
    }

    init() {
        this.resize();
        this.createParticles();
        this.createDust();
        this.bindEvents();
        this.animate();
    }

    resize() {
        this.canvas.width = window.innerWidth;
        this.canvas.height = window.innerHeight;
    }

    bindEvents() {
        window.addEventListener('resize', () => {
            this.resize();
            this.particles = [];
            this.dustParticles = [];
            this.createParticles();
            this.createDust();
        });

        document.addEventListener('mousemove', (e) => {
            this.mouse.x = e.clientX;
            this.mouse.y = e.clientY;
        });
    }

    createParticles() {
        const count = Math.floor((this.canvas.width * this.canvas.height) / 18000);
        for (let i = 0; i < count; i++) {
            this.particles.push(this.newParticle());
        }
    }

    newParticle() {
        const types = ['gold', 'white', 'red'];
        const type = types[Math.floor(Math.random() * types.length)];
        const colors = {
            gold: `rgba(245, ${170 + Math.floor(Math.random() * 60)}, ${40 + Math.floor(Math.random() * 30)}, `,
            white: `rgba(255, 255, 255, `,
            red: `rgba(214, ${30 + Math.floor(Math.random() * 20)}, ${30 + Math.floor(Math.random() * 20)}, `
        };

        return {
            x: Math.random() * this.canvas.width,
            y: Math.random() * this.canvas.height,
            vx: (Math.random() - 0.5) * 0.4,
            vy: -Math.random() * 0.6 - 0.1,
            size: Math.random() * 2 + 0.5,
            alpha: Math.random() * 0.6 + 0.1,
            maxAlpha: Math.random() * 0.7 + 0.2,
            growing: Math.random() > 0.5,
            growSpeed: Math.random() * 0.008 + 0.003,
            colorBase: colors[type],
            type,
            life: 0,
            maxLife: Math.random() * 300 + 200
        };
    }

    createDust() {
        const count = Math.floor((this.canvas.width * this.canvas.height) / 6000);
        for (let i = 0; i < count; i++) {
            this.dustParticles.push({
                x: Math.random() * this.canvas.width,
                y: Math.random() * this.canvas.height,
                vx: (Math.random() - 0.5) * 0.15,
                vy: -Math.random() * 0.2,
                size: Math.random() * 1.5 + 0.3,
                alpha: Math.random() * 0.3,
                growing: Math.random() > 0.5,
                growSpeed: Math.random() * 0.004 + 0.001
            });
        }
    }

    updateParticle(p) {
        p.life++;

        // Mouse attraction (subtle)
        const dx = this.mouse.x - p.x;
        const dy = this.mouse.y - p.y;
        const dist = Math.sqrt(dx * dx + dy * dy);
        if (dist < 200) {
            p.vx += dx * 0.00003;
            p.vy += dy * 0.00003;
        }

        // Speed limit
        const speed = Math.sqrt(p.vx * p.vx + p.vy * p.vy);
        if (speed > 1.5) {
            p.vx = (p.vx / speed) * 1.5;
            p.vy = (p.vy / speed) * 1.5;
        }

        p.x += p.vx;
        p.y += p.vy;

        // Fade in/out based on life
        if (p.life < 60) {
            p.alpha = (p.life / 60) * p.maxAlpha;
        } else if (p.life > p.maxLife - 60) {
            p.alpha = ((p.maxLife - p.life) / 60) * p.maxAlpha;
        }

        // Wrap at edges
        if (p.y < -10) p.y = this.canvas.height + 10;
        if (p.x < -10) p.x = this.canvas.width + 10;
        if (p.x > this.canvas.width + 10) p.x = -10;
        if (p.y > this.canvas.height + 10) p.y = -10;

        // Reset when life ends
        if (p.life >= p.maxLife) {
            Object.assign(p, this.newParticle(), { x: Math.random() * this.canvas.width, y: this.canvas.height + 10 });
        }
    }

    drawParticle(p) {
        const grd = this.ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.size * 2);
        grd.addColorStop(0, p.colorBase + p.alpha + ')');
        grd.addColorStop(1, p.colorBase + '0)');

        this.ctx.beginPath();
        this.ctx.arc(p.x, p.y, p.size * 2, 0, Math.PI * 2);
        this.ctx.fillStyle = grd;
        this.ctx.fill();

        // Core dot
        this.ctx.beginPath();
        this.ctx.arc(p.x, p.y, p.size * 0.5, 0, Math.PI * 2);
        this.ctx.fillStyle = p.colorBase + Math.min(p.alpha * 1.5, 0.9) + ')';
        this.ctx.fill();
    }

    drawConnections() {
        const maxDist = 100;
        for (let i = 0; i < this.particles.length; i++) {
            for (let j = i + 1; j < this.particles.length; j++) {
                const dx = this.particles[i].x - this.particles[j].x;
                const dy = this.particles[i].y - this.particles[j].y;
                const dist = Math.sqrt(dx * dx + dy * dy);
                if (dist < maxDist && this.particles[i].type === 'gold' && this.particles[j].type === 'gold') {
                    this.ctx.beginPath();
                    this.ctx.moveTo(this.particles[i].x, this.particles[i].y);
                    this.ctx.lineTo(this.particles[j].x, this.particles[j].y);
                    this.ctx.strokeStyle = `rgba(245, 197, 66, ${(1 - dist / maxDist) * 0.08})`;
                    this.ctx.lineWidth = 0.5;
                    this.ctx.stroke();
                }
            }
        }
    }

    animate() {
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

        // Draw dust
        for (const d of this.dustParticles) {
            d.x += d.vx;
            d.y += d.vy;
            if (d.growing) {
                d.alpha += d.growSpeed;
                if (d.alpha >= 0.3) d.growing = false;
            } else {
                d.alpha -= d.growSpeed;
                if (d.alpha <= 0) { d.growing = true; d.x = Math.random() * this.canvas.width; d.y = Math.random() * this.canvas.height; }
            }
            if (d.y < -5) d.y = this.canvas.height + 5;
            this.ctx.beginPath();
            this.ctx.arc(d.x, d.y, d.size, 0, Math.PI * 2);
            this.ctx.fillStyle = `rgba(245, 197, 66, ${d.alpha})`;
            this.ctx.fill();
        }

        // Draw connections
        this.drawConnections();

        // Draw particles
        for (const p of this.particles) {
            this.updateParticle(p);
            this.drawParticle(p);
        }

        this.animId = requestAnimationFrame(() => this.animate());
    }

    destroy() {
        if (this.animId) cancelAnimationFrame(this.animId);
    }
}

// Auto-init
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('hero-canvas')) {
        window.tgParticles = new ParticleSystem('hero-canvas');
    }
});
