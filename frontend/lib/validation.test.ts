import { describe, expect, it } from 'vitest';
import { defaultFeatures, validateCredentials, validateFeatures } from './validation';

describe('validateFeatures', () => {
  it('accepts the default feature set', () => {
    expect(validateFeatures(defaultFeatures())).toEqual([]);
  });
  it('rejects out-of-range and non-numeric values', () => {
    const errors = validateFeatures({ ...defaultFeatures(), Slope: 500, Aspect: 'abc' });
    expect(errors).toHaveLength(2);
  });
  it('rejects soil types removed from the training data', () => {
    expect(validateFeatures({ ...defaultFeatures(), Soil_Type: 8 })).toHaveLength(1);
  });
});

describe('validateCredentials', () => {
  it('flags bad email and short password', () => {
    expect(validateCredentials('nope', 'longenough')).toMatch(/email/i);
    expect(validateCredentials('a@b.co', 'short')).toMatch(/8 characters/);
    expect(validateCredentials('a@b.co', 'longenough')).toBeNull();
  });
});
