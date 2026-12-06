import { Component } from '../../component.js';

/** One tab panel. Visibility stays in the consumer's template. */
export class TabPanel extends Component {
    setup() {
        this.tabsOwner = null;
        this.ownerErrorReported = false;
        this.state = this.reactive({
            name: this.readName(),
        });
    }

    mount() {
        this.tabsOwner = this.owner('tabs');
        queueMicrotask(() => {
            if (!this.el.isConnected || this.tabsOwner || this.ownerErrorReported) return;
            this.ownerErrorReported = true;
            console.error("Component 'tab-panel' requires an ancestor component 'tabs'.");
        });
    }

    mergeScope() {
        return {
            get name() { return this.state.name; },
            get selected() { return this.tabsOwner?.isSelected(this.state.name) ?? false; },
        };
    }

    readName() {
        return String(this.attrs.get('name') ?? '').trim();
    }

    attributeChanged(name) {
        if (name === 'name') this.state.name = this.readName();
    }
}
