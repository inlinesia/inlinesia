import { useState } from 'react';

function AdminThemePage(props) {
    const { csrfToken, currentTheme, statusMessage, updateUrl, themes } = props;
    const [selected, setSelected] = useState(currentTheme);

    return (
        <div className="page-content">
            <section className="welcome-row">
                <div>
                    <div className="eyebrow"><span className="eyebrow-line" /> SETTING</div>
                    <h1>Tema tampilan</h1>
                    <p className="page-subtitle">Pilih tema warna yang dipakai di seluruh halaman Inlinesia. Pilihan langsung berlaku dan tersimpan di peramban ini.</p>
                </div>
            </section>
            {statusMessage && <div className="admin-flash" role="status">{statusMessage}</div>}

            <form className="panel theme-settings-card" data-theme-form method="POST" action={updateUrl}>
                <input type="hidden" name="_token" value={csrfToken} />
                <input type="hidden" name="_method" value="PATCH" />
                <div className="panel-heading">
                    <div>
                        <span className="section-kicker">THEME</span>
                        <h2>Pilih tema</h2>
                    </div>
                </div>

                <div className="theme-option-grid">
                    {themes.map((theme) => (
                        <label className="theme-option" data-theme-option key={theme.value}>
                            <input
                                type="radio"
                                name="theme"
                                value={theme.value}
                                checked={selected === theme.value}
                                onChange={() => setSelected(theme.value)}
                            />
                            <span className={`theme-option-preview ${theme.preview}`}>
                                <span className="theme-preview-chrome">
                                    <span className="theme-preview-pill" />
                                    <span className="theme-preview-pill" />
                                </span>
                                <span className="theme-preview-cards">
                                    <span className="theme-preview-card" />
                                    <span className="theme-preview-card" />
                                </span>
                            </span>
                            <span className="theme-option-meta">
                                <span>
                                    <strong>{theme.label}</strong>
                                    <small>{theme.description}</small>
                                </span>
                                <span className="theme-option-check" aria-hidden="true">✓</span>
                            </span>
                        </label>
                    ))}
                </div>

                <div className="theme-settings-footer">
                    <button className="button button-primary" type="submit">Simpan tema</button>
                    <span className="theme-settings-status" data-theme-status role="status">
                        Perubahan langsung diterapkan di semua halaman.
                    </span>
                </div>
            </form>
        </div>
    );
}

export default AdminThemePage;
