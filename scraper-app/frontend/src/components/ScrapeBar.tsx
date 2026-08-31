'use client';

import React, { useState } from 'react';
import type { ScrapeMessage } from '@/hooks/useScrapeActions';
import { PRESET_URLS } from '@/config/presets';

interface ScrapeBarProps {
  onScrape: (url: string, useProxy: boolean) => Promise<boolean>;
  onSeedDemo: () => Promise<void>;
  isScraping: boolean;
  message: ScrapeMessage | null;
  onClearMessage: () => void;
}

export const ScrapeBar: React.FC<ScrapeBarProps> = ({
  onScrape,
  onSeedDemo,
  isScraping,
  message,
  onClearMessage,
}) => {
  const [url, setUrl] = useState('');
  const [useProxy, setUseProxy] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!url.trim() || isScraping) return;

    const success = await onScrape(url.trim(), useProxy);
    if (success) {
      setUrl('');
    }
  };

  const handleSelectPreset = (presetUrl: string) => {
    setUrl(presetUrl);
    onClearMessage();
  };

  return (
    <div className="scrape-card">
      <div className="scrape-card-header">
        <div>
          <h2 className="scrape-title">Scrape eCommerce Product</h2>
          <p className="scrape-subtitle">
            Enter an eCommerce product URL (Amazon, Jumia, or HTML sandbox) to extract and store product details.
          </p>
        </div>
        <button
          type="button"
          onClick={onSeedDemo}
          disabled={isScraping}
          className="btn-secondary"
          title="Scrape multiple sandbox products at once"
        >
          {isScraping ? 'Processing...' : '⚡ Seed Demo Products'}
        </button>
      </div>

      <form onSubmit={handleSubmit} className="scrape-form">
        <div className="input-group">
          <span className="input-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="2" y1="12" x2="22" y2="12"></line>
              <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
            </svg>
          </span>
          <input
            type="url"
            value={url}
            onChange={(e) => setUrl(e.target.value)}
            placeholder="https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html"
            required
            className="url-input"
            disabled={isScraping}
          />
          <button
            type="submit"
            disabled={isScraping || !url.trim()}
            className="btn-primary"
          >
            {isScraping ? (
              <>
                <span className="spinner-small"></span>
                <span>Scraping...</span>
              </>
            ) : (
              <>
                <span>Scrape Now</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <line x1="5" y1="12" x2="19" y2="12"></line>
                  <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
              </>
            )}
          </button>
        </div>

        <div className="scrape-options">
          <label className="proxy-checkbox">
            <input
              type="checkbox"
              checked={useProxy}
              onChange={(e) => setUseProxy(e.target.checked)}
              disabled={isScraping}
            />
            <span className="checkbox-custom"></span>
            <span className="checkbox-label">
              Route via <strong>Go Proxy Microservice</strong> (Dynamic rotation)
            </span>
          </label>

          <div className="presets-list">
            <span className="presets-label">Presets:</span>
            {PRESET_URLS.map((preset, index) => (
              <button
                key={index}
                type="button"
                className="btn-chip"
                onClick={() => handleSelectPreset(preset.url)}
              >
                {preset.label}
              </button>
            ))}
          </div>
        </div>
      </form>

      {message && (
        <div className={`alert-banner ${message.type}`}>
          <span className="alert-icon">
            {message.type === 'success' ? '✓' : '⚠'}
          </span>
          <span className="alert-text">{message.text}</span>
          <button
            type="button"
            className="alert-close"
            onClick={onClearMessage}
            aria-label="Dismiss alert"
          >
            ×
          </button>
        </div>
      )}
    </div>
  );
};
