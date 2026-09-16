'use client';

import { useState } from 'react';
import { getRecaptchaToken, loadRecaptcha } from '../../lib/recaptcha';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || '/api';

export default function ContactSection({ section }) {
  const { settings = {} } = section;
  const [formData, setFormData] = useState({
    name: '',
    email: '',
    phone: '',
    subject: '',
    message: '',
  });
  const [status, setStatus] = useState(null);

  const handleChange = (e) => {
    setFormData((prev) => ({ ...prev, [e.target.name]: e.target.value }));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setStatus('sending');
    const token = await getRecaptchaToken('contact');
    try {
      const res = await fetch(`${API_BASE}/contact`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ...formData, recaptcha_token: token }),
      });
      if (res.ok) {
        setStatus('success');
        setFormData({ name: '', email: '', phone: '', subject: '', message: '' });
      } else {
        setStatus('error');
      }
    } catch {
      setStatus('error');
    }
  };

  return (
    <section className="section contact">
      <div className="container">
        <div className="section-header">
          {settings.title && (
            <h2 className="section-title">{settings.title}</h2>
          )}
          {settings.description && (
            <p className="section-desc">{settings.description}</p>
          )}
        </div>

        <div className="contact-grid">
          <form className="contact-form" onSubmit={handleSubmit} onMouseEnter={loadRecaptcha} onFocus={loadRecaptcha}>
            <div className="form-row">
              <div className="form-group">
                <label htmlFor="name">Név</label>
                <input
                  type="text"
                  id="name"
                  name="name"
                  value={formData.name}
                  onChange={handleChange}
                  required
                />
              </div>
              <div className="form-group">
                <label htmlFor="email">E-mail</label>
                <input
                  type="email"
                  id="email"
                  name="email"
                  value={formData.email}
                  onChange={handleChange}
                  required
                />
              </div>
            </div>
            <div className="form-row">
              <div className="form-group">
                <label htmlFor="phone">Telefonszám</label>
                <input
                  type="tel"
                  id="phone"
                  name="phone"
                  value={formData.phone}
                  onChange={handleChange}
                />
              </div>
              <div className="form-group">
                <label htmlFor="subject">Tárgy</label>
                <input
                  type="text"
                  id="subject"
                  name="subject"
                  value={formData.subject}
                  onChange={handleChange}
                  required
                />
              </div>
            </div>
            <div className="form-group">
              <label htmlFor="message">Üzenet</label>
              <textarea
                id="message"
                name="message"
                value={formData.message}
                onChange={handleChange}
                required
              />
            </div>
            <button type="submit" className="btn btn-primary btn-full" disabled={status === 'sending'}>
              {status === 'sending' ? 'Küldés...' : 'Küldés'}
            </button>
            {status === 'success' && (
              <p style={{ color: 'var(--green)', marginTop: '12px', textAlign: 'center', fontWeight: 700 }}>
                Üzenet sikeresen elküldve!
              </p>
            )}
            {status === 'error' && (
              <p style={{ color: 'var(--red)', marginTop: '12px', textAlign: 'center', fontWeight: 700 }}>
                Hiba történt. Próbálja újra.
              </p>
            )}
          </form>

          <div className="contact-info">
            {settings.email && (
              <div className="contact-info-card">
                <div className="contact-icon ci-blue">
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <rect x="2" y="4" width="20" height="16" rx="2" />
                    <path d="M22 4L12 13 2 4" />
                  </svg>
                </div>
                <div>
                  <p className="contact-info-label">E-mail</p>
                  <p>{settings.email}</p>
                </div>
              </div>
            )}

            {settings.location && (
              <div className="contact-info-card">
                <div className="contact-icon ci-green">
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z" />
                    <circle cx="12" cy="10" r="3" />
                  </svg>
                </div>
                <div>
                  <p className="contact-info-label">Cím</p>
                  <p>{settings.location}</p>
                </div>
              </div>
            )}

            {(settings.facebook_url || settings.youtube_url) && (
              <div className="contact-socials">
                <p className="contact-info-label">Kövess minket</p>
                <div className="social-links">
                  {settings.facebook_url && (
                    <a
                      href={settings.facebook_url}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="social-link sl-blue"
                      aria-label="Facebook"
                    >
                      <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                      </svg>
                    </a>
                  )}
                  {settings.youtube_url && (
                    <a
                      href={settings.youtube_url}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="social-link sl-red"
                      aria-label="YouTube"
                    >
                      <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" />
                      </svg>
                    </a>
                  )}
                </div>
              </div>
            )}
          </div>
        </div>
      </div>
    </section>
  );
}
