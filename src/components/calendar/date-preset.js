import { Component } from '../../component.js';
import { Host } from '../../host.js';

export class DatePreset extends Component {
    static scoped = false;

    mount() {
        this.listen(this.el, 'click', (event) => {
            if (event.defaultPrevented || this.el.matches(':disabled, [aria-disabled="true"]')) return;
            for (let node = this.el.parentElement; node; node = node.parentElement) {
                const host = Host.from(node);
                const calendar = host?.component('date-picker') ?? host?.component('calendar');
                if (!calendar) continue;
                event.preventDefault();
                calendar.applyPreset(this.attrs.get('value'), this.attrs.get('preset'));
                return;
            }
        });
    }
}
