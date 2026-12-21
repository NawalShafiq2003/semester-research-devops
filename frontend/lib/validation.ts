export type Features = Record<string, number>;

export type Field =
  | { key: string; label: string; kind: 'number'; min: number; max: number; def: number }
  | { key: string; label: string; kind: 'select'; options: number[]; def: number };

export const SOIL_TYPES = [1, 2, 3, 4, 5, 6, 9, 10, 11, 12, 13, 14, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26,
  27, 28, 29, 30, 31, 32, 33, 34, 35, 37, 38, 39, 40];

/** Mirrors the model schema (ranges of the published Covertype data). */
export const FIELDS: Field[] = [
  { key: 'Elevation', label: 'Elevation (m)', kind: 'number', min: 1859, max: 3858, def: 2411 },
  { key: 'Aspect', label: 'Aspect (°)', kind: 'number', min: 0, max: 359, def: 350 },
  { key: 'Slope', label: 'Slope (°)', kind: 'number', min: 0, max: 66, def: 22 },
  { key: 'Horizontal_Distance_To_Hydrology', label: 'Horiz. dist. to water', kind: 'number', min: 0, max: 1397, def: 201 },
  { key: 'Vertical_Distance_To_Hydrology', label: 'Vert. dist. to water', kind: 'number', min: -173, max: 601, def: 96 },
  { key: 'Horizontal_Distance_To_Roadways', label: 'Horiz. dist. to road', kind: 'number', min: 0, max: 7117, def: 297 },
  { key: 'Hillshade_9am', label: 'Hillshade 9am', kind: 'number', min: 0, max: 255, def: 174 },
  { key: 'Hillshade_Noon', label: 'Hillshade noon', kind: 'number', min: 0, max: 255, def: 197 },
  { key: 'Hillshade_3pm', label: 'Hillshade 3pm', kind: 'number', min: 0, max: 255, def: 157 },
  { key: 'Horizontal_Distance_To_Fire_Points', label: 'Horiz. dist. to fire point', kind: 'number', min: 0, max: 7173, def: 201 },
  { key: 'Wilderness_Area', label: 'Wilderness area', kind: 'select', options: [1, 2, 3, 4], def: 4 },
  { key: 'Soil_Type', label: 'Soil type', kind: 'select', options: SOIL_TYPES, def: 10 },
];

export function defaultFeatures(): Features {
  return Object.fromEntries(FIELDS.map((f) => [f.key, f.def]));
}

/** Returns human readable errors (empty when valid). */
export function validateFeatures(values: Record<string, unknown>): string[] {
  const errors: string[] = [];
  for (const f of FIELDS) {
    const raw = values[f.key];
    const v = Number(raw);
    if (raw === '' || raw === undefined || Number.isNaN(v)) {
      errors.push(`${f.label} must be a number`);
    } else if (f.kind === 'number' && (v < f.min || v > f.max)) {
      errors.push(`${f.label} must be between ${f.min} and ${f.max}`);
    } else if (f.kind === 'select' && !f.options.includes(v)) {
      errors.push(`${f.label} must be one of ${f.options.join(', ')}`);
    }
  }
  return errors;
}

export function validateCredentials(email: string, password: string): string | null {
  if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) return 'Enter a valid email address';
  if (password.length < 8) return 'Password must be at least 8 characters';
  return null;
}
