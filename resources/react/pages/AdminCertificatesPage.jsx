import { useState } from 'react';

const FONT_VALUES = ['judul', 'nama', 'isi'];

function AdminCertificatesPage(props) {
    const {
        events,
        selectedEventId,
        categories,
        selectedCategory,
        hanyaLunas: initialHanyaLunas,
        registrations,
        certificateThemes,
        certificateBackgrounds,
        certificateFonts,
        canvaConnection,
        canvaConfigured,
        canvaCallbackUrl,
        csrfToken,
        routes,
    } = props;

    const dashboardUrl = routes.dashboard ?? '/admin/react';

    const [previewTitle, setPreviewTitle] = useState('SERTIFIKAT PARTISIPASI');
    const [previewTheme, setPreviewTheme] = useState(certificateThemes[0]?.value ?? 'klasik');
    const [previewBackgroundUrl, setPreviewBackgroundUrl] = useState(null);
    const [typography, setTypography] = useState({
        judul: { font: 'georgia', size: 26 },
        nama: { font: 'georgia', size: 24 },
        isi: { font: 'georgia', size: 12 },
    });
    const [signerName, setSignerName] = useState('');
    const [signerJob, setSignerJob] = useState('');
    const [selectedParticipants, setSelectedParticipants] = useState(
        registrations.map((registration) => registration.id)
    );

    const toggleParticipant = (id) => {
        setSelectedParticipants((current) => current.includes(id)
            ? current.filter((item) => item !== id)
            : [...current, id]);
    };

    const currentEvent = events.find((event) => event.id === selectedEventId);

    return (
        <div className="page-content account-admin-page">
            <section className="welcome-row">
                <div>
                    <div className="eyebrow"><span className="eyebrow-line" /> ADMIN</div>
                    <h1>Cetak sertifikat/piagam</h1>
                    <p className="page-subtitle">Pilih event dan peserta, lalu cetak satu sertifikat per halaman. Bisa disimpan sebagai PDF lewat dialog cetak browser.</p>
                </div>
                <a className="form-back-link" href={dashboardUrl}>Kembali ke panel</a>
            </section>

            <section className="submission-card certificate-canva-card" aria-labelledby="canva-sertifikat-heading">
                <header className="submission-heading">
                    <div>
                        <h2 id="canva-sertifikat-heading">Canva Autofill (opsional)</h2>
                        {!canvaConfigured ? (
                            <>
                                <p>Fitur API ini untuk Brand Template Autofill dan tidak diperlukan untuk memakai desain Canva sebagai latar. Untuk itu, unggah PNG/JPG pada bagian desain latar di bawah.</p>
                                <p>Integrasi belum dikonfigurasi untuk Canva Autofill. Jika ingin mengaktifkan fitur API ini, admin server perlu mengatur <code>CANVA_CLIENT_ID</code> dan <code>CANVA_CLIENT_SECRET</code>.</p>
                                <p>URL callback untuk didaftarkan: <code>{canvaCallbackUrl}</code></p>
                            </>
                        ) : canvaConnection ? (
                            <>
                                <p>Akun Canva bersama terhubung. Fitur Autofill ini opsional; desain latar yang diunggah tidak memerlukan koneksi API.</p>
                                {canvaConnection.brand_template_id ? (
                                    <p>Template terpilih: <strong>{canvaConnection.brand_template_name}</strong></p>
                                ) : <p>Pilih Brand Template yang sudah disiapkan untuk Autofill.</p>}
                            </>
                        ) : (
                            <p>Fitur API ini opsional dan hanya untuk mengambil Brand Template Autofill. Untuk memakai desain Canva sebagai latar, unggah PNG/JPG di bagian desain latar.</p>
                        )}
                    </div>
                </header>
                {canvaConfigured && (
                    <div className="submission-actions">
                        {canvaConnection ? (
                            <>
                                <a className="account-edit-link" href={routes.canvaTemplates}>Pilih template Canva</a>
                                <a className="account-edit-link" href={routes.canvaConnect}>Hubungkan ulang akun</a>
                            </>
                        ) : <a className="submission-approve" href={routes.canvaConnect}>Hubungkan Canva</a>}
                    </div>
                )}
            </section>

            <section className="submission-card certificate-background-library" aria-labelledby="certificate-background-heading">
                <header className="submission-heading">
                    <div>
                        <h2 id="certificate-background-heading">Desain sertifikat dari Canva</h2>
                        <p>Unduh desain Canva sebagai PNG atau JPG, lalu simpan di sini agar dapat dipilih saat mencetak.</p>
                    </div>
                </header>
                <form method="POST" action={routes.backgroundsStore} encType="multipart/form-data" className="certificate-background-upload">
                    <input type="hidden" name="_token" value={csrfToken} />
                    {selectedEventId && <input type="hidden" name="event_id" value={selectedEventId} />}
                    <label>Nama desain
                        <input type="text" name="name" maxLength={100} placeholder="Mis. Piagam Juara Biru" required />
                    </label>
                    <label>Orientasi desain
                        <select name="orientation" defaultValue="landscape" required>
                            <option value="landscape">A4 mendatar (landscape)</option>
                            <option value="portrait">A4 tegak (portrait)</option>
                        </select>
                    </label>
                    <label>File desain (PNG/JPG)
                        <input type="file" name="image" accept=".png,.jpg,.jpeg,image/png,image/jpeg" required />
                        <small>Maksimal 10 MB. Simpan desain tanpa nama peserta yang berubah-ubah.</small>
                    </label>
                    <button type="submit" className="submission-approve">Simpan desain</button>
                </form>
                {certificateBackgrounds.length === 0 ? (
                    <div className="listing-empty-state"><h3>Belum ada desain latar</h3><p>Unggah desain Canva pertama Anda di atas.</p></div>
                ) : (
                    <div className="certificate-background-library-grid">
                        {certificateBackgrounds.map((background) => (
                            <article className="certificate-background-library-item" key={background.id}>
                                <img src={background.image_url} alt={`Pratinjau ${background.name}`} loading="lazy" />
                                <div>
                                    <strong>{background.name}</strong>
                                    <small>{background.orientation === 'portrait' ? 'A4 tegak' : 'A4 mendatar'}</small>
                                </div>
                                <form method="POST" action={routes.backgroundsDestroy.replace('__ID__', String(background.id))}>
                                    <input type="hidden" name="_token" value={csrfToken} />
                                    <input type="hidden" name="_method" value="DELETE" />
                                    {selectedEventId && <input type="hidden" name="event_id" value={selectedEventId} />}
                                    <button type="submit" className="account-edit-link">Hapus desain</button>
                                </form>
                            </article>
                        ))}
                    </div>
                )}
            </section>

            <section className="submission-card" aria-labelledby="pilih-event">
                <header className="submission-heading"><h2 id="pilih-event">1. Pilih event &amp; filter</h2></header>
                <form method="GET" action={routes.index} className="certificate-filter-form" style={{ display: 'grid', gap: '12px', maxWidth: '640px' }}>
                    <label>Event
                        <select name="event_id" defaultValue={selectedEventId ?? ''} style={{ width: '100%' }}>
                            <option value="">— Pilih event —</option>
                            {events.map((event) => (
                                <option value={event.id} key={event.id}>{event.name} — {event.startDate}</option>
                            ))}
                        </select>
                    </label>
                    <div style={{ display: 'flex', flexWrap: 'wrap', gap: '12px', alignItems: 'end' }}>
                        <label style={{ flex: 1, minWidth: '180px' }}>Kategori (KU)
                            <select name="kategori" defaultValue={selectedCategory ?? ''} style={{ width: '100%' }}>
                                <option value="">Semua kategori</option>
                                {categories.map((category) => <option value={category} key={category}>{category}</option>)}
                            </select>
                        </label>
                        <label style={{ display: 'flex', gap: '6px', alignItems: 'center', paddingBottom: '6px' }}>
                            <input type="checkbox" name="hanya_lunas" value="1" defaultChecked={initialHanyaLunas} /> Hanya peserta lunas
                        </label>
                    </div>
                    <div><button className="submission-approve" type="submit">Tampilkan peserta</button></div>
                </form>
            </section>

            {currentEvent && (
                <section className="submission-card" aria-labelledby="pilih-peserta" style={{ marginTop: '16px' }}>
                    <header className="submission-heading">
                        <div>
                            <span className="account-eyebrow">{currentEvent.name}</span>
                            <h2 id="pilih-peserta">2. Pilih peserta &amp; isian sertifikat</h2>
                            <p>{currentEvent.startDate} — {currentEvent.venue} — {registrations.length} peserta ditampilkan</p>
                        </div>
                    </header>

                    <form method="POST" action={routes.print} encType="multipart/form-data" id="form-cetak-sertifikat">
                        <input type="hidden" name="_token" value={csrfToken} />
                        <input type="hidden" name="event_id" value={currentEvent.id} />

                        <fieldset style={{ border: '1px solid var(--border,#d8d8d8)', borderRadius: '8px', margin: '0 0 14px', padding: '12px' }}>
                            <legend>Isian sertifikat</legend>
                            <div style={{ display: 'grid', gap: '12px', maxWidth: '760px' }}>
                                <label>Judul sertifikat
                                    <input type="text" name="judul" value={previewTitle} onChange={(event) => setPreviewTitle(event.target.value)} maxLength={255} style={{ width: '100%' }} />
                                </label>
                                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '12px' }}>
                                    <label>Nomor mulai
                                        <input type="number" name="nomor_mulai" defaultValue="1" min="0" max="999999" style={{ width: '120px' }} />
                                    </label>
                                    <label>Ukuran kertas
                                        <select name="kertas" defaultValue="a4-landscape">
                                            <option value="a4-landscape">A4 landscape (mendatar)</option>
                                            <option value="a4">A4 (tegak)</option>
                                        </select>
                                    </label>
                                </div>

                                <fieldset className="certificate-theme-picker" style={{ border: 0, margin: 0, padding: 0 }}>
                                    <legend>Tema sertifikat bawaan</legend>
                                    <div className="certificate-theme-options">
                                        {certificateThemes.map((theme) => (
                                            <label className="certificate-theme-option" key={theme.value}>
                                                <input type="radio" name="tema" value={theme.value} checked={previewTheme === theme.value} onChange={() => { setPreviewTheme(theme.value); setPreviewBackgroundUrl(null); }} />
                                                <span><strong>{theme.label}</strong><small>{theme.description}</small></span>
                                            </label>
                                        ))}
                                    </div>
                                </fieldset>

                                <fieldset className="certificate-background-picker">
                                    <legend>Desain latar Canva</legend>
                                    <div className="certificate-background-options">
                                        <label className="certificate-background-option certificate-background-option--default">
                                            <input type="radio" name="background_id" value="" checked={!previewBackgroundUrl} onChange={() => setPreviewBackgroundUrl(null)} />
                                            <span className="certificate-background-thumbnail certificate-background-thumbnail--default" aria-hidden="true" />
                                            <span><strong>Tanpa latar Canva</strong><small>Gunakan tema bawaan</small></span>
                                        </label>
                                        {certificateBackgrounds.map((background) => (
                                            <label className="certificate-background-option" key={background.id}>
                                                <input
                                                    type="radio"
                                                    name="background_id"
                                                    value={background.id}
                                                    checked={previewBackgroundUrl === background.image_url}
                                                    onChange={() => setPreviewBackgroundUrl(background.image_url)}
                                                />
                                                <img src={background.image_url} alt="" loading="lazy" />
                                                <span><strong>{background.name}</strong><small>{background.orientation === 'portrait' ? 'A4 tegak' : 'A4 mendatar'}</small></span>
                                            </label>
                                        ))}
                                    </div>
                                </fieldset>

                                <fieldset className="certificate-typography-picker">
                                    <legend>Font dan ukuran huruf</legend>
                                    <div className="certificate-typography-grid">
                                        {FONT_VALUES.map((key) => (
                                            <div className="certificate-typography-control" key={key}>
                                                <strong>{key === 'judul' ? 'Judul' : key === 'nama' ? 'Nama peserta' : 'Isi sertifikat'}</strong>
                                                <label htmlFor={`font-${key}`}>Font</label>
                                                <select
                                                    id={`font-${key}`}
                                                    name={`font_${key}`}
                                                    value={typography[key].font}
                                                    onChange={(event) => setTypography((current) => ({ ...current, [key]: { ...current[key], font: event.target.value } }))}
                                                >
                                                    {certificateFonts.map((font) => <option value={font.value} key={font.value}>{font.label}</option>)}
                                                </select>
                                                <label htmlFor={`ukuran-${key}`}>Ukuran (pt)</label>
                                                <input
                                                    id={`ukuran-${key}`}
                                                    type="number"
                                                    name={`ukuran_${key}`}
                                                    min="8"
                                                    max="48"
                                                    value={typography[key].size}
                                                    onChange={(event) => setTypography((current) => ({ ...current, [key]: { ...current[key], size: event.target.value } }))}
                                                />
                                            </div>
                                        ))}
                                    </div>
                                </fieldset>

                                <fieldset className="certificate-upload-picker">
                                    <legend>Tanda tangan dan stempel</legend>
                                    <div className="certificate-upload-grid">
                                        <label>Tanda tangan (PNG)
                                            <input type="file" name="tanda_tangan" accept=".png,image/png" />
                                            <small>Opsional, maksimal 2 MB.</small>
                                        </label>
                                        <label>Stempel (PNG)
                                            <input type="file" name="stempel" accept=".png,image/png" />
                                            <small>Opsional, maksimal 2 MB.</small>
                                        </label>
                                    </div>
                                </fieldset>

                                <section className="certificate-preview-panel" aria-labelledby="preview-sertifikat-heading">
                                    <h3 id="preview-sertifikat-heading">Preview sertifikat</h3>
                                    <div className="certificate-preview-stage">
                                        <article className={`certificate certificate--${previewTheme}`} aria-label="Contoh tampilan sertifikat">
                                            {previewBackgroundUrl && <img className="certificate-background-image" src={previewBackgroundUrl} alt="" />}
                                            <span className="certificate-number">No. 001</span>
                                            <div className="certificate-org">Inlinesia</div>
                                            <h2 className={`certificate-title certificate-font--${typography.judul.font}`} style={{ fontSize: `${typography.judul.size}pt` }}>{previewTitle}</h2>
                                            <p className={`certificate-lead certificate-font--${typography.isi.font}`} style={{ fontSize: `${typography.isi.size}pt` }}>Dengan ini disertifikatkan bahwa</p>
                                            <div className={`certificate-name certificate-font--${typography.nama.font}`} style={{ fontSize: `${typography.nama.size}pt` }}>Nama Atlet</div>
                                            <p className={`certificate-sub certificate-font--${typography.isi.font}`} style={{ fontSize: `${typography.isi.size}pt` }}>Kategori (KU): <strong>Junior Putra</strong> — Klub: <strong>Klub Inline</strong></p>
                                            <p className={`certificate-event certificate-font--${typography.isi.font}`} style={{ fontSize: `${typography.isi.size}pt` }}>{currentEvent.name}</p>
                                            <p className={`certificate-meta certificate-font--${typography.isi.font}`} style={{ fontSize: `${typography.isi.size}pt` }}>{currentEvent.startDate} — {currentEvent.venue}</p>
                                            <div className="certificate-footer">
                                                <div className="certificate-signature">
                                                    <div className={`line certificate-font--${typography.isi.font}`} style={{ fontSize: `${typography.isi.size}pt` }}>
                                                        <strong>{signerName || 'Nama penandatangan'}</strong><br />
                                                        <span>{signerJob || 'Jabatan'}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </article>
                                    </div>
                                </section>

                                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '12px' }}>
                                    <label style={{ flex: 1, minWidth: '180px' }}>Nama penandatangan
                                        <input type="text" name="penandatangan_nama" value={signerName} onChange={(event) => setSignerName(event.target.value)} maxLength={255} placeholder="Nama" style={{ width: '100%' }} />
                                    </label>
                                    <label style={{ flex: 1, minWidth: '180px' }}>Jabatan penandatangan
                                        <input type="text" name="penandatangan_jabatan" value={signerJob} onChange={(event) => setSignerJob(event.target.value)} maxLength={255} placeholder="Mis. Ketua Pelaksana" style={{ width: '100%' }} />
                                    </label>
                                </div>
                            </div>
                        </fieldset>

                        <div className="submission-actions" style={{ marginBottom: '10px' }}>
                            <button className="account-edit-link" type="button" onClick={() => setSelectedParticipants(registrations.map((item) => item.id))}>Pilih semua</button>
                            <button className="account-edit-link" type="button" onClick={() => setSelectedParticipants([])}>Kosongkan</button>
                        </div>

                        {registrations.length === 0 ? (
                            <div className="listing-empty-state"><h3>Tidak ada peserta yang cocok</h3><p>Peserta disetujui akan muncul di sini. Coba ubah filter kategori atau matikan "Hanya peserta lunas".</p></div>
                        ) : (
                            <>
                                <div className="account-table-card" style={{ overflow: 'auto' }}>
                                    <table className="account-table event-roster-table" style={{ width: '100%' }}>
                                        <thead>
                                            <tr>
                                                <th scope="col" style={{ width: '36px' }}><span className="visually-hidden">Pilih</span></th>
                                                <th scope="col">Nama peserta</th>
                                                <th scope="col">Kategori (KU)</th>
                                                <th scope="col">Klub</th>
                                                <th scope="col">BIB</th>
                                                <th scope="col">Status bayar</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {registrations.map((registration) => (
                                                <tr key={registration.id}>
                                                    <td>
                                                        <input
                                                            type="checkbox"
                                                            name="peserta[]"
                                                            value={registration.id}
                                                            checked={selectedParticipants.includes(registration.id)}
                                                            onChange={() => toggleParticipant(registration.id)}
                                                            aria-label={`Pilih ${registration.participantName}`}
                                                        />
                                                    </td>
                                                    <th scope="row">{registration.participantName}</th>
                                                    <td>{registration.category || '—'}</td>
                                                    <td>{registration.clubName || 'Mandiri'}</td>
                                                    <td>{registration.bib || '—'}</td>
                                                    <td>{registration.paymentStatus === 'paid' ? 'Terbayar' : registration.paymentStatus === 'pending' ? 'Menunggu konfirmasi' : 'Belum bayar'}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                                <div className="submission-actions" style={{ marginTop: '14px' }}>
                                    <button className="submission-approve" type="submit">Cetak sertifikat terpilih</button>
                                </div>
                            </>
                        )}
                    </form>
                </section>
            )}
        </div>
    );
}

export default AdminCertificatesPage;
