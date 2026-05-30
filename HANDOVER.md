# Handover Notes: Refinement of Warehouse Anomaly & Alerting System

## 1. Current Progress Summary
- **Database Schema**: Consolidated all warehouse-related updates into a single migration (`2026_04_10_130001_create_gudang_table.php`). Added new columns: `ventilasi`, `kipas`, `alarm`, `is_manual_ventilasi`, `is_manual_kipas`, `min_suhu`, `max_suhu`, `min_kelembaban`, `max_kelembaban`, `last_alert_at`, and `anomaly_started_at`.
- **UI/UX**: 
    - The warehouse cards in **Monitoring** and **Control** pages now turn glowing red if conditions exceed thresholds (exclusive to the **Mandor** role).
    - Polling mechanism is currently used for data updates and alert checking.
    - Theme accents (Green) have been applied consistently across both light and dark modes.

## 2. Next Implementation: Anomaly State Machine
The next developer should implement the following logic in the backend (likely within the `MqttSubscribeCommand` or a dedicated service):

### Anomaly Logic Flow:
1. **Initial Detection**: If sensor data is out of bounds and `anomaly_started_at` is `NULL`, set `anomaly_started_at = now()`.
2. **Monitoring Window (15 Minutes)**:
   - Continue reading data for 15 minutes.
   - If conditions return to normal at any point, set `anomaly_started_at = NULL` and `last_alert_at = NULL`.
3. **Alert Trigger**:
   - If 15 minutes have passed since `anomaly_started_at` and conditions are still bad:
     - Trigger the Alert/Siren (1 minute ON).
     - Update `last_alert_at = now()`.
4. **Repeat Cycle**:
   - After the 1-minute alert ends, wait another 15 minutes.
   - If still bad, trigger again.
5. **Master Switch Reset**:
   - If the `alarm` (Automatic Alarm) toggle is turned **OFF**, immediately clear both `anomaly_started_at` and `last_alert_at`.
   - If turned back **ON**, start the 15-minute monitoring cycle from the next detected anomaly.

## 3. Recommended Optimization
- **Transition to WebSockets**: Replace the current `Cache::pull` polling for alerts with **Laravel Reverb**. This will allow the backend to "push" the alert immediately to the frontend, making the siren/modal trigger instantaneous and reducing server overhead.

## 4. Key Files to Reference
- `app/Models/Gudang.php`: Model with new fields and casts.
- `database/migrations/2026_04_10_130001_create_gudang_table.php`: Consolidated schema.
- `resources/js/components/GudangMonitorCard.vue`: Current frontend alert/siren logic.
- `app/Console/Commands/MqttSubscribeCommand.php`: Where sensor data is processed.
