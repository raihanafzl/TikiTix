/**
 * preview 3d "lihat dari kursi", cuma tampilan pakai css 3d transform.
 * x ke kanan, y ke bawah, z ke arah penonton. layar di z = 0
 */
const COL_GAP = 64;
const ROW_GAP = 96;
const ROW_RISE = 24;
const SCREEN_DIST = 420;
const EYE_HEIGHT = 112;

export default (layout) => ({
    open: false,
    camRow: 0,
    camCol: 0,
    overview: false,
    animate: true,
    rows: layout.rows, // [{ label, seats: [{ id, code, number }] }]
    perspective: 640,
    lastFocus: null,

    get rowCount() {
        return this.rows.length;
    },

    get maxCols() {
        return Math.max(...this.rows.map((r) => r.seats.length), 1);
    },

    get screenWidth() {
        return Math.max(this.maxCols * COL_GAP * 1.2, 560);
    },

    get screenHeight() {
        return Math.round(this.screenWidth * 0.42);
    },

    get screenCenterY() {
        return -(this.screenHeight / 2) - 70;
    },

    get camSeat() {
        return this.rows[this.camRow]?.seats[this.camCol] ?? null;
    },

    seatPos(r, c) {
        const n = this.rows[r].seats.length;
        return {
            x: (c - (n - 1) / 2) * COL_GAP,
            y: -r * ROW_RISE,
            z: SCREEN_DIST + r * ROW_GAP,
        };
    },

    // posisiin kamera ke (cx, cy, cz)
    cameraTransform(cx, cy, cz, target, lookFactor = 1) {
        const dx = target.x - cx;
        const dy = target.y - cy;
        const dz = target.z - cz;
        const yaw = Math.atan2(-dx, -dz) * (180 / Math.PI) * -1 * lookFactor;
        const dist = Math.hypot(dx, dz);
        const pitch = Math.atan2(-dy, dist) * (180 / Math.PI) * lookFactor;
        const p = this.perspective;

        return `translateZ(${p}px) rotateX(${pitch.toFixed(2)}deg) rotateY(${yaw.toFixed(2)}deg) translate3d(${-cx}px, ${-cy}px, ${-cz}px)`;
    },

    worldStyle() {
        // lihat agak ke bawah tengah layar
        const screen = { x: 0, y: this.screenCenterY * 0.45, z: 0 };
        let transform;

        if (this.overview || ! this.camSeat) {
            // kamera di belakang atas studio
            const back = SCREEN_DIST + (this.rowCount + 1.5) * ROW_GAP;
            const target = { x: 0, y: this.screenCenterY * 0.4, z: SCREEN_DIST * 0.5 };
            transform = this.cameraTransform(0, -this.rowCount * ROW_RISE - 300, back, target);
        } else {
            const s = this.seatPos(this.camRow, this.camCol);
            // posisi mata dari kursi yg dipilih
            transform = this.cameraTransform(s.x, s.y - EYE_HEIGHT, s.z - 6, screen, 0.85);
        }

        const transition = this.animate ? 'transform 1.1s cubic-bezier(0.22, 1, 0.36, 1)' : 'none';

        return `transform: ${transform}; transition: ${transition};`;
    },

    seatStyle(r, c) {
        const { x, y, z } = this.seatPos(r, c);
        // kursi di belakang kamera disembunyiin
        const hidden = ! this.overview && r >= this.camRow;

        return `transform: translate3d(${x - 26}px, ${y - 62}px, ${z}px); opacity: ${hidden ? 0 : 1};`;
    },

    stepStyle(r) {
        const n = this.rows[r].seats.length;
        const width = n * COL_GAP + 80;
        const { y, z } = this.seatPos(r, 0);
        const hidden = ! this.overview && r > this.camRow;

        // geser setengah tinggi biar pas di lantai
        return `width: ${width}px; height: ${ROW_GAP}px; transform: translate3d(${-width / 2}px, ${y - ROW_GAP / 2}px, ${z}px) rotateX(90deg); opacity: ${hidden ? 0 : 1};`;
    },

    screenStyle() {
        return `width: ${this.screenWidth}px; height: ${this.screenHeight}px; transform: translate3d(${-this.screenWidth / 2}px, ${this.screenCenterY - this.screenHeight / 2}px, 0px);`;
    },

    seatState(id) {
        if (this.camSeat && this.camSeat.id === id) return 'kamera';
        if (this.isOccupied(id)) return 'terisi';
        if (this.selected.includes(id)) return 'dipilih';
        return 'tersedia';
    },

    // teks buat screen reader
    get description() {
        if (! this.camSeat) return '';
        const rowPart = this.camRow < this.rowCount / 3 ? 'depan' : this.camRow < (this.rowCount * 2) / 3 ? 'tengah' : 'belakang';
        const n = this.rows[this.camRow].seats.length;
        const colPart = this.camCol < n / 3 ? 'sisi kiri' : this.camCol < (n * 2) / 3 ? 'tengah' : 'sisi kanan';

        return `Kursi ${this.camSeat.code} · baris ${rowPart} (${this.camRow + 1} dari ${this.rowCount}), ${colPart}`;
    },

    get camStatus() {
        if (! this.camSeat) return '';
        if (this.isOccupied(this.camSeat.id)) return 'terisi';
        if (this.selected.includes(this.camSeat.id)) return 'dipilih';
        return 'tersedia';
    },

    get canPick() {
        return this.camStatus === 'tersedia' && this.selected.length < this.max;
    },

    locate(id) {
        for (let r = 0; r < this.rows.length; r++) {
            const c = this.rows[r].seats.findIndex((s) => s.id === id);
            if (c !== -1) return [r, c];
        }
        return null;
    },

    reducedMotion() {
        return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
    },

    // buka preview dari kursi terakhir dipilih, atau kursi tengah
    show3d() {
        const lastPicked = this.selected[this.selected.length - 1];
        const found = lastPicked ? this.locate(lastPicked) : null;
        const r = found ? found[0] : Math.floor(this.rowCount / 2);
        const c = found ? found[1] : Math.floor(this.rows[r].seats.length / 2);

        this.lastFocus = document.activeElement;
        this.camRow = r;
        this.camCol = c;
        this.overview = true;
        this.animate = false;
        this.open = true;

        this.$nextTick(() => {
            const stage = this.$refs.stage;
            if (stage) this.perspective = Math.round(Math.max(420, Math.min(stage.clientWidth * 0.75, 760)));
            this.$refs.dialog?.focus();

            // 2 frame biar animasinya jalan
            requestAnimationFrame(() => requestAnimationFrame(() => {
                this.animate = ! this.reducedMotion();
                this.overview = false;
            }));
        });
    },

    close3d() {
        this.open = false;
        this.lastFocus?.focus?.();
    },

    moveTo(r, c) {
        this.animate = ! this.reducedMotion();
        this.camRow = Math.max(0, Math.min(r, this.rowCount - 1));
        this.camCol = Math.max(0, Math.min(c, this.rows[this.camRow].seats.length - 1));
    },

    stepCol(dir) {
        this.moveTo(this.camRow, this.camCol + dir);
    },

    stepRow(dir) {
        // jaga posisi kolom pas pindah baris
        const r = Math.max(0, Math.min(this.camRow + dir, this.rowCount - 1));
        const ratio = this.camCol / Math.max(this.rows[this.camRow].seats.length - 1, 1);
        this.moveTo(r, Math.round(ratio * (this.rows[r].seats.length - 1)));
    },

    toggleOverview() {
        this.animate = ! this.reducedMotion();
        this.overview = ! this.overview;
    },

    onKey(e) {
        const map = { ArrowLeft: () => this.stepCol(-1), ArrowRight: () => this.stepCol(1), ArrowUp: () => this.stepRow(-1), ArrowDown: () => this.stepRow(1) };
        if (map[e.key]) {
            e.preventDefault();
            map[e.key]();
        }
    },

    pick() {
        if (! this.canPick) return;
        this.selected.push(this.camSeat.id);
        this.close3d();
    },
});
