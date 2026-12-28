import { useState } from 'react';
import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function SummaryCard({ label, value, foot, className = '', warn }) {
    return (
        <article className={`finance-summary-card ${className}`.trim()}>
            <span className="finance-summary-label">{label}</span>
            <strong className="finance-summary-value">{value}</strong>
            {foot && <small className="finance-summary-foot">{foot}</small>}
            {warn && <small className="finance-summary-warn">{warn}</small>}
        </article>
    );
}

function MonthlyChart({ chart }) {
    const peak = Math.max(1, ...chart.map((m) => Math.max(m.income, m.refund, m.expense)));

    return (
        <section className="finance-chart" aria-label="Grafik pemasukan, refund, dan pengeluaran enam bulan terakhir">
            <div className="finance-chart-heading">
                <div>
                    <span className="form-step">01</span>
                    <h2>Pergerakan enam bulan terakhir</h2>
                </div>
                <div className="finance-chart-legend">
                    <span><i className="finance-swatch is-income" aria-hidden="true" />Pemasukan</span>
                    <span><i className="finance-swatch is-refund" aria-hidden="true" />Refund peserta</span>
                    <span><i className="finance-swatch is-expense" aria-hidden="true" />Pengeluaran</span>
                </div>
            </div>
            <div className="finance-chart-bars">
                {chart.map((month) => (
                    <div
                        className="finance-chart-column"
                        key={month.full}
                        title={`${month.full}: pemasukan ${month.incomeLabel}, refund ${month.refundLabel}, pengeluaran ${month.expenseLabel}`}
                    >
                        <div className="finance-chart-pair">
                            <span className="finance-bar is-income" style={{ height: `${month.income > 0 ? Math.max(3, Math.round(month.income / peak * 100)) : 0}%` }} />
                            <span className="finance-bar is-refund" style={{ height: `${month.refund > 0 ? Math.max(3, Math.round(month.refund / peak * 100)) : 0}%` }} />
                            <span className="finance-bar is-expense" style={{ height: `${month.expense > 0 ? Math.max(3, Math.round(month.expense / peak * 100)) : 0}%` }} />
                        </div>
                        <span className="finance-chart-label">{month.label}</span>
                    </div>
                ))}
            </div>
        </section>
    );
}

function FinanceEntryForm({ categories, oldInput, routes, csrfToken, today, errors }) {
    const [type, setType] = useState(oldInput.type || 'income');
    const [category, setCategory] = useState(oldInput.category || Object.keys(categories[oldInput.type || 'income'])[0]);
    const typeCategories = categories[type] ?? {};
    const categoryOptions = Object.keys(typeCategories);

    function handleTypeChange(value) {
        setType(value);
        setCategory(Object.keys(categories[value] ?? {})[0] ?? '');
    }

    return (
        <section className="form-section">
            <div className="form-section-heading">
                <span className="form-step">03</span>
                <div>
                    <h2>Catat pemasukan atau pengeluaran</h2>
                    <p>Pemasukan pendaftaran tidak dicatat di sini karena sudah dihitung otomatis dari pembayaran peserta.</p>
                </div>
            </div>
            <form className="finance-form form-fields" method="POST" action={routes.store}>
                <input type="hidden" name="_token" value={csrfToken} />

                <div className="form-field">
                    <label htmlFor="finance-type">Jenis <span>*</span></label>
                    <select id="finance-type" name="type" value={type} onChange={(e) => handleTypeChange(e.target.value)} required>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                </div>

                <div className="form-field">
                    <label htmlFor="finance-category">KU (Kelompok Usia) <span>*</span></label>
                    <select id="finance-category" name="category" value={category} onChange={(e) => setCategory(e.target.value)} required>
                        {categoryOptions.map((key) => (
                            <option value={key} key={key}>{typeCategories[key]}</option>
                        ))}
                    </select>
                </div>

                <div className="form-field form-field-full">
                    <label htmlFor="finance-description">Keterangan <span>*</span></label>
                    <input id="finance-description" name="description" defaultValue={oldInput.description} maxLength={180} required placeholder="Contoh: Sponsor utama BCA" />
                </div>

                <div className="form-field">
                    <label htmlFor="finance-amount">Nominal (Rp) <span>*</span></label>
                    <input id="finance-amount" name="amount" type="number" min="1" step="1" inputMode="numeric" defaultValue={oldInput.amount} required placeholder="2500000" />
                </div>

                <div className="form-field">
                    <label htmlFor="finance-date">Tanggal <span>*</span></label>
                    <input id="finance-date" name="occurred_on" type="date" max={today} defaultValue={oldInput.occurred_on || today} required />
                </div>

                <div className="form-field form-field-full">
                    <label htmlFor="finance-notes">Catatan <span className="optional-label">opsional</span></label>
                    <input id="finance-notes" name="notes" defaultValue={oldInput.notes} maxLength={255} placeholder="Nominal persetujuan, nomor invoice, dan sejenisnya" />
                </div>

                {errors.amount?.length > 0 && <small className="field-error">{errors.amount[0]}</small>}

                <div className="form-field form-field-full finance-form-actions">
                    <button className="account-submit" type="submit">Simpan catatan</button>
                </div>
            </form>
        </section>
    );
}

function EventFinancePage(props) {
    const {
        event,
        isAdmin,
        summary,
        chart,
        expenseBreakdown,
        transactions,
        registrationEntries,
        categories,
        oldInput,
        errors,
        validationErrors,
        routes,
        csrfToken,
        today,
        statusMessage,
    } = props;

    const breakdownPeak = Math.max(1, ...expenseBreakdown.map((row) => row.total));

    return (
        <div className="public-site">
            <PublicHeader props={props} />
            <main className="public-application-page event-finance-page">
                <section className="event-form-heading">
                    <div>
                        <div className="account-eyebrow">{isAdmin ? 'PENGELOLAAN ADMIN' : 'KEUANGAN KEJUARAAN'}</div>
                        <h1>Keuangan event</h1>
                        <p className="page-subtitle">{event.name} · {event.dateRange} · {event.venue}</p>
                    </div>
                    <div>
                        <a className="form-back-link" href={routes.bladeIndex}>Buka tampilan lengkap (Blade)</a>
                        <a className="form-back-link" href={routes.dashboard}>Kembali ke kelola event</a>
                    </div>
                </section>

                {statusMessage && <div className="public-flash" role="status">{statusMessage}</div>}

                {validationErrors.length > 0 && (
                    <div className="form-errors" role="alert">
                        <strong>Catatan keuangan belum tersimpan.</strong>
                        <ul>
                            {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                        </ul>
                    </div>
                )}

                <section className="finance-summary" aria-label="Ringkasan keuangan">
                    <SummaryCard
                        label="Pemasukan pendaftaran"
                        value={summary.registrationIncome ? `Rp ${summary.registrationIncomeLabel.replace(/^Rp\s*/, '')}` : 'Rp 0'}
                        foot={(
                            <>
                                Dari {summary.paidCount} pembayaran terkonfirmasi
                                {summary.registrationRefunds > 0 && ` · refund ${summary.registrationRefundsLabel}`}
                                {summary.pendingIncome > 0 && (
                                    <> · <span className="finance-summary-pending">{summary.pendingIncomeLabel} masih menunggu</span></>
                                )}
                            </>
                        )}
                        warn={summary.feesUncalculated
                            ? `Nominal tarif belum dihitung untuk ${summary.paidCount} peserta ini, jadi belum ada yang bisa dijumlahkan.`
                            : null}
                    />
                    <SummaryCard
                        label="Pemasukan lain"
                        value={summary.otherIncome ? `Rp ${summary.otherIncomeLabel.replace(/^Rp\s*/, '')}` : 'Rp 0'}
                        foot={(
                            <>
                                Sponsor, merchandise, donasi
                                {summary.sponsorIncome > 0 && ` · ${summary.sponsorIncomeLabel} dari sponsor`}
                            </>
                        )}
                    />
                    <SummaryCard
                        label="Pengeluaran"
                        value={summary.expenses ? `Rp ${summary.expensesLabel.replace(/^Rp\s*/, '')}` : 'Rp 0'}
                        foot={`${summary.expenseNoteCount} catatan pengeluaran`}
                    />
                    <SummaryCard
                        label="Saldo"
                        className={summary.balance >= 0 ? 'is-positive' : 'is-negative'}
                        value={summary.balanceAbsLabel}
                        foot={`${summary.balance >= 0 ? 'Surplus' : 'Defisit'} · total pemasukan ${summary.totalIncomeLabel}`}
                    />
                </section>

                <MonthlyChart chart={chart} />

                {expenseBreakdown.length > 0 && (
                    <section className="finance-breakdown" aria-label="Rincian pengeluaran per KU">
                        <div className="finance-chart-heading">
                            <div>
                                <span className="form-step">02</span>
                                <h2>Pengeluaran per KU</h2>
                            </div>
                        </div>
                        <ul className="finance-breakdown-list">
                            {expenseBreakdown.map((row) => (
                                <li key={row.label}>
                                    <span className="finance-breakdown-label">{row.label}</span>
                                    <span className="finance-breakdown-track">
                                        <i style={{ width: `${Math.max(2, Math.round(row.total / breakdownPeak * 100))}%` }} />
                                    </span>
                                    <span className="finance-breakdown-total">{row.totalLabel}</span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <FinanceEntryForm
                    categories={categories}
                    oldInput={oldInput}
                    routes={routes}
                    csrfToken={csrfToken}
                    today={today}
                    errors={errors}
                />

                <section className="form-section">
                    <div className="form-section-heading">
                        <span className="form-step">04</span>
                        <div>
                            <h2>Riwayat pembayaran dan refund peserta</h2>
                            <p>Setiap pelunasan selisih tarif dan pengembalian dana tercatat di sini.</p>
                        </div>
                    </div>
                    {registrationEntries.length === 0 ? (
                        <p className="finance-summary-foot">Belum ada riwayat pembayaran peserta yang dicatat sejak pencatatan transaksi diaktifkan.</p>
                    ) : (
                        <div className="finance-table-wrap">
                            <table className="account-table finance-table">
                                <caption className="sr-only">Riwayat pembayaran dan refund peserta</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Tanggal</th>
                                        <th scope="col">Peserta</th>
                                        <th scope="col">Keterangan</th>
                                        <th scope="col" className="finance-numeric">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {registrationEntries.map((entry) => (
                                        <tr className={`finance-row is-${entry.type === 'payment' ? 'income' : 'expense'}`} key={entry.id}>
                                            <td>{entry.occurredAtLabel}</td>
                                            <td>{entry.participantName}</td>
                                            <td>{entry.description}</td>
                                            <td className="finance-numeric">
                                                {entry.type === 'payment' ? '+' : '−'} {entry.amountLabel}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>

                <section className="form-section">
                    <div className="form-section-heading">
                        <span className="form-step">05</span>
                        <div>
                            <h2>Riwayat catatan</h2>
                            <p>{transactions.length} catatan manual, di luar pemasukan pendaftaran yang dihitung otomatis.</p>
                        </div>
                    </div>

                    {transactions.length === 0 ? (
                        <div className="listing-empty-state">
                            <span aria-hidden="true">◷</span>
                            <h3>Belum ada catatan keuangan</h3>
                            <p>Catat sponsor atau pengeluaran di atas supaya saldo event bisa dipantau.</p>
                        </div>
                    ) : (
                        <div className="finance-table-wrap">
                            <table className="account-table finance-table">
                                <caption className="sr-only">Daftar catatan pemasukan dan pengeluaran manual</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Tanggal</th>
                                        <th scope="col">Keterangan</th>
                                        <th scope="col">KU (Kelompok Usia)</th>
                                        <th scope="col" className="finance-numeric">Nominal</th>
                                        <th scope="col"><span className="sr-only">Aksi</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {transactions.map((transaction) => (
                                        <tr className={`finance-row is-${transaction.type}`} key={transaction.id}>
                                            <td>{transaction.occurredOnLabel}</td>
                                            <td>
                                                <strong>{transaction.description}</strong>
                                                {transaction.notes && <small> {transaction.notes}</small>}
                                            </td>
                                            <td>
                                                <span className={`finance-badge is-${transaction.type}`}>{transaction.categoryLabel}</span>
                                            </td>
                                            <td className="finance-numeric">
                                                {transaction.isIncome ? '+' : '−'} {transaction.amountLabel}
                                            </td>
                                            <td className="finance-row-actions">
                                                <details className="finance-edit">
                                                    <summary>Ubah</summary>
                                                    <form className="finance-edit-form" method="POST" action={transaction.updateUrl}>
                                                        <input type="hidden" name="_token" value={csrfToken} />
                                                        <input type="hidden" name="_method" value="PATCH" />
                                                        <label htmlFor={`edit-${transaction.id}-description`}>Keterangan</label>
                                                        <input id={`edit-${transaction.id}-description`} name="description" defaultValue={transaction.description} maxLength={180} required />
                                                        <div className="finance-edit-pair">
                                                            <span>
                                                                <label htmlFor={`edit-${transaction.id}-amount`}>Nominal (Rp)</label>
                                                                <input id={`edit-${transaction.id}-amount`} name="amount" type="number" min="1" step="1" inputMode="numeric" defaultValue={transaction.amount} required />
                                                            </span>
                                                            <span>
                                                                <label htmlFor={`edit-${transaction.id}-date`}>Tanggal</label>
                                                                <input id={`edit-${transaction.id}-date`} name="occurred_on" type="date" max={today} defaultValue={transaction.occurredOn} required />
                                                            </span>
                                                        </div>
                                                        <label htmlFor={`edit-${transaction.id}-notes`}>Catatan</label>
                                                        <input id={`edit-${transaction.id}-notes`} name="notes" defaultValue={transaction.notes ?? ''} maxLength={255} />
                                                        <input type="hidden" name="type" value={transaction.type} />
                                                        <input type="hidden" name="category" value={transaction.category} />
                                                        <button className="account-submit" type="submit">Simpan perubahan</button>
                                                    </form>
                                                </details>
                                                <form className="finance-delete" method="POST" action={transaction.destroyUrl}>
                                                    <input type="hidden" name="_token" value={csrfToken} />
                                                    <input type="hidden" name="_method" value="DELETE" />
                                                    <button className="finance-delete-button" type="submit">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default EventFinancePage;
