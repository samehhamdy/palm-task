import { describe, it, expect } from 'vitest';
import { getErrorMessage } from '../api';

describe('getErrorMessage', () => {
  it('returns message from Error instance', () => {
    const err = new Error('something broke');
    expect(getErrorMessage(err, 'fallback')).toBe('something broke');
  });

  it('returns fallback for non-Error values', () => {
    expect(getErrorMessage('string error', 'fallback')).toBe('fallback');
  });

  it('returns fallback for null', () => {
    expect(getErrorMessage(null, 'fallback')).toBe('fallback');
  });

  it('returns fallback for undefined', () => {
    expect(getErrorMessage(undefined, 'fallback')).toBe('fallback');
  });

  it('returns fallback for Error with empty message', () => {
    const err = new Error('');
    expect(getErrorMessage(err, 'fallback')).toBe('fallback');
  });
});
