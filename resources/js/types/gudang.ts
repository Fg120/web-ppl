export interface EffectiveControls {
    ventilasi: number;
    kipas: number;
    kipas2: boolean;
    pemanas: boolean;
    kipas2_locked_by_pemanas: boolean;
}

export interface GudangControlInfo {
    id: number;
    nama: string;
    kode: string;
    ventilasi: number;
    kipas: number;
    kipas2: boolean;
    pemanas: boolean;
    alarm: boolean;
    is_manual_ventilasi: boolean;
    is_manual_kipas: boolean;
    is_manual_kipas2: boolean;
    is_manual_pemanas: boolean;
    effective_controls: EffectiveControls;
    latest_suhu: number | null;
    latest_kelembaban: number | null;
    min_suhu: number | null;
    max_suhu: number | null;
    min_kelembaban: number | null;
    max_kelembaban: number | null;
}

export interface GudangMonitorInfo extends GudangControlInfo {
    latest_time: string | null;
    log_count: number;
}
