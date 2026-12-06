import xas, { autoInstall, install } from './plugin.js';
import { Xas } from './xas.js';
import { Option } from './components/select/option.js';
import { Select } from './components/select/select.js';
import { SelectControl } from './components/select/select-control.js';

Xas.components.register('select', Select);
Xas.components.register('option', Option);
Xas.components.register('select-control', SelectControl);

export default xas;
export { install, autoInstall };
export { display } from './display/display.js';
export { Xas } from './xas.js';
export { Component } from './component.js';
export { ComponentRegistry } from './registry.js';
export { Host } from './host.js';
export { normalizeAttachmentSpec, parseAttachmentSpec } from './plugin.js';
export { Select } from './components/select/select.js';
export { Option } from './components/select/option.js';
export { SelectControl } from './components/select/select-control.js';
