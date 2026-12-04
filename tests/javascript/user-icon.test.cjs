const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {test} = require('node:test');
const vm = require('node:vm');

const root = path.resolve(__dirname, '../..');
const qui = path.resolve(root, '../../bin/qui/qui');

function load(file, dependencies = {}) {
    let result;
    vm.runInNewContext(fs.readFileSync(file, 'utf8'), {
        AbortController, CustomEvent,
        Class: function (definition) { return definition; },
        define: (_name, imports, factory) => {
            result = factory(...imports.map(name => dependencies[name]));
        }
    }, {filename: file});
    return result;
}

test('legacy account action follows disable() and enable() across openings', () => {
    const Items = load(path.join(qui, 'controls/menu/Items.js'));
    class Menu {
        constructor(options) {
            this.items = new Items();
            this.beforeOpen = options.onBeforeOpen;
        }
        addItem(item) { return this.items.addItem(item); }
        addEvent() {}
        bind() {}
        open() {
            const opening = this.items.copy();
            this.beforeOpen(opening);
            return opening.visible()[0];
        }
    }

    const icon = Object.create(load(path.join(root, 'bin/frontend/controls/UserIcon.js'), {
        'qui/controls/menu/Menu': Menu
    }));
    const button = Object.assign(new EventTarget(), {dataset: {items: '[]'}, getAttribute: () => ''});
    icon.getElm = () => ({querySelector: selector => selector.startsWith('template') ? null : button});
    icon.getAttribute = () => false;
    icon.fireEvent = () => {};
    icon.connect();

    const child = Object.create(load(path.join(qui, 'controls/contextmenu/Item.js')));
    child.getType = () => child.Type;
    child.getAttribute = () => 'Account action';
    const clicks = [];
    child.fireEvent = (name, args) => clicks.push([name, ...args]);
    child.disable();
    icon.$Menu.appendChild(child);

    assert.equal(icon.$Menu.open().disabled, true);
    child.enable();
    const action = icon.$Menu.open();
    assert.equal(action.disabled, false);
    const event = new Event('click');
    action.onSelect(action, event);
    assert.deepEqual(clicks, [['click', child, event]]);

    child.disable();
    action.onSelect(action, event);
    assert.equal(clicks.length, 1, 'disabling an already open action also blocks its handler');
    assert.equal(icon.$Menu.open().disabled, true);
});
