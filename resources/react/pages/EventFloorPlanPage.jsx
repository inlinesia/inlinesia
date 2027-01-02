import { useEffect, useRef } from 'react';
import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';
import { mountFloorPlanEditor } from '../../js/floor-plan-editor.js';
import '../../css/floor-plan.css';

export default function EventFloorPlanPage(props) {
    const editorRoot = useRef(null);
    const { canEdit, event, floorPlan, hasSavedFloorPlan, routes } = props;

    useEffect(() => mountFloorPlanEditor(editorRoot.current, {
        readOnly: !canEdit,
        initialPlan: floorPlan,
        saveUrl: routes.saveFloorPlan,
        csrfToken: props.csrfToken,
    }), [canEdit, floorPlan, hasSavedFloorPlan, props.csrfToken, routes.saveFloorPlan]);

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="profile-page event-floor-plan-page">
                <header className="profile-heading">
                    <span className="account-eyebrow">DENAH KEJUARAAN</span>
                    <h1>Denah venue</h1>
                    <p>{event.name} · {event.venue}{event.venueAddress ? `, ${event.venueAddress}` : ''}</p>
                    <a className="account-back-link" href={routes.back}>{routes.backLabel}</a>
                </header>

                {/* Kartu utama ini menampung kontrol dan kanvas editor denah. */}
                <section className="floor-plan-workspace" aria-labelledby="floor-plan-heading">
                    <div className="floor-plan-heading">
                        <div>
                            <h2 id="floor-plan-heading">{canEdit ? 'Atur ruang venue' : 'Denah venue'}</h2>
                            <p>
                                {canEdit
                                    ? 'Pilih Garis atau Objek, lalu tarik pada denah untuk menggambar.'
                                    : 'Denah venue yang dibagikan oleh pengelola event.'}
                            </p>
                        </div>
                        <p className="floor-plan-session-note">
                            {canEdit
                                ? 'Simpan denah agar semua orang dapat melihat versi terbaru.'
                                : 'Denah publik. Anda dapat menggeser dan memperbesar tampilan.'}
                        </p>
                    </div>

                    <div className="floor-plan-editor" ref={editorRoot}>
                        <div className="floor-plan-toolbar" aria-label="Alat dan tampilan denah">
                            <div className="floor-plan-tool-group" role="group" aria-label="Mode editor">
                                <button type="button" data-floor-plan-mode="draw" disabled={!canEdit}>Garis</button>
                                <button type="button" data-floor-plan-mode="select" className="is-active" aria-pressed="true">
                                    {canEdit ? 'Pilih/Edit' : 'Pilih'}
                                </button>
                                <button type="button" data-floor-plan-mode="object" disabled={!canEdit}>Objek</button>
                                <button type="button" data-floor-plan-mode="text" disabled={!canEdit}>Teks</button>
                                <button type="button" data-floor-plan-mode="pan">Geser</button>
                            </div>
                            <div className="floor-plan-settings" aria-label="Pengaturan denah">
                                <label>
                                    Skala
                                    <select data-floor-plan-scale defaultValue={String(floorPlan.scale)} disabled={!canEdit}>
                                        <option value="0.1">10 cm/titik</option>
                                        <option value="0.2">20 cm/titik</option>
                                        <option value="0.3">30 cm/titik</option>
                                        <option value="0.4">40 cm/titik</option>
                                        <option value="0.5">50 cm/titik</option>
                                        <option value="0.6">60 cm/titik</option>
                                        <option value="0.7">70 cm/titik</option>
                                        <option value="0.8">80 cm/titik</option>
                                        <option value="0.9">90 cm/titik</option>
                                        <option value="1">1 m/titik</option>
                                    </select>
                                </label>
                                <label>
                                    Jenis objek
                                    <select data-floor-plan-object-type defaultValue="column" disabled={!canEdit}>
                                        <option value="column">Kolom</option>
                                        <option value="table">Meja</option>
                                        <option value="chair">Kursi</option>
                                        <option value="bed">Tempat tidur</option>
                                        <option value="sofa">Sofa</option>
                                        <option value="cabinet">Lemari</option>
                                        <option value="window">Jendela</option>
                                        <option value="door">Pintu</option>
                                        <option value="rect">Persegi panjang</option>
                                        <option value="circle">Lingkaran</option>
                                    </select>
                                </label>
                            </div>
                            {canEdit && (
                                <div className="floor-plan-save-actions">
                                    <button type="button" className="is-save" data-floor-plan-action="save">
                                        {hasSavedFloorPlan ? 'Simpan perubahan' : 'Simpan denah'}
                                    </button>
                                    <a href={routes.publicFloorPlan}>Lihat halaman publik</a>
                                </div>
                            )}
                            <div className="floor-plan-tool-group" role="group" aria-label="Perbesar atau geser tampilan">
                                <button type="button" data-floor-plan-action="zoom-in" aria-label="Perbesar denah">＋</button>
                                <span data-floor-plan-zoom>100%</span>
                                <button type="button" data-floor-plan-action="zoom-out" aria-label="Perkecil denah">－</button>
                                <button type="button" className="is-secondary" data-floor-plan-action="reset-view">Reset</button>
                                <button type="button" data-floor-plan-action="undo" aria-label="Urungkan perubahan" disabled>Urungkan</button>
                                <button type="button" data-floor-plan-action="fullscreen" aria-pressed="false">Layar penuh</button>
                            </div>
                        </div>

                        <div className="floor-plan-status" aria-live="polite">
                            <p data-floor-plan-status>Pilih mode untuk mulai.</p>
                            <p data-floor-plan-measurement>Total panjang garis: 0 m</p>
                            <p data-floor-plan-selection>Belum ada objek dipilih.</p>
                            <p data-floor-plan-save-status>
                                {hasSavedFloorPlan ? 'Denah tersimpan dan dapat dilihat publik.' : 'Denah belum disimpan.'}
                            </p>
                        </div>

                        <div className="floor-plan-canvas-shell" data-floor-plan-canvas-shell>
                            <canvas data-floor-plan-canvas aria-label="Kanvas denah venue interaktif" tabIndex={0} />
                            {canEdit && (
                                <div
                                    className="floor-plan-context-toolbar"
                                    data-floor-plan-context
                                    role="toolbar"
                                    aria-label="Aksi untuk elemen terpilih"
                                    hidden
                                >
                                    <div className="floor-plan-context-size" data-floor-plan-context-type="object">
                                        <label>
                                            Lebar (m)
                                            <input data-floor-plan-width type="number" defaultValue="1" min="0.1" step="0.1" />
                                        </label>
                                        <label>
                                            Panjang (m)
                                            <input data-floor-plan-height type="number" defaultValue="1" min="0.1" step="0.1" />
                                        </label>
                                        <button type="button" data-floor-plan-action="update-size">Ubah ukuran</button>
                                    </div>
                                    <button type="button" data-floor-plan-action="rotate" data-floor-plan-context-type="object,text">
                                        Putar 90°
                                    </button>
                                    <button type="button" data-floor-plan-action="edit-text" data-floor-plan-context-type="text">
                                        Edit teks
                                    </button>
                                    <button type="button" className="is-secondary" data-floor-plan-action="duplicate" data-floor-plan-context-type="line,object,text">
                                        Duplikat
                                    </button>
                                    <button type="button" className="is-danger" data-floor-plan-action="delete" data-floor-plan-context-type="line,object,text">
                                        Hapus
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}
