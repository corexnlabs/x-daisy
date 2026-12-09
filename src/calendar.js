export { default } from './index.js';
export * from './index.js';

import { Xas } from './xas.js';
import { Calendar } from './components/calendar/calendar.js';
import { DatePicker } from './components/calendar/date-picker.js';
import { DatePreset } from './components/calendar/date-preset.js';

export { Calendar, DatePicker, DatePreset };

Xas.components.register('calendar', Calendar);
Xas.components.register('date-picker', DatePicker);
Xas.components.register('date-preset', DatePreset);
