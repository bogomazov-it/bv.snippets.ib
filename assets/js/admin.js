(function () {
    'use strict';

    var TYPES = [
        'string',
        'text',
        'html',
        'file',
        'image',
        'list',
        'bool',
        'date',
        'time',
        'group'
    ];

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/[&<>"']/g, function (char) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[char];
            });
    }

    function uid() {
        return Math.random().toString(36).slice(2, 9);
    }

    function defaults(type) {
        switch (type) {
            case 'group':
                return { multiple: false, fields: [] };
            case 'list':
                return { options: [] };
            case 'html':
                return { height: 240 };
            default:
                return {};
        }
    }

    function createField(index) {
        return {
            code: 'field_' + (index + 1),
            name: 'Новое поле',
            type: 'string',
            multiple: false,
            required: false,
            settings: {}
        };
    }

    function clone(value) {
        return JSON.parse(JSON.stringify(value));
    }

    window.BvSnippetsSchemaEditor = {
        data: [],
        root: null,

        mount: function (id, data) {
            this.root = document.getElementById(id);
            if (!this.root) return;
            this.data = clone(Array.isArray(data) ? data : []);
            this.draw();
        },

        get: function () {
            return clone(this.data);
        },

        draw: function () {
            var self = this;
            if (!this.root) return;
            this.root.innerHTML = '';

            var schema = document.createElement('div');
            schema.className = 'bv-snippets-schema';

            var actions = document.createElement('div');
            actions.className = 'bv-snippets-schema-actions';

            var addButton = document.createElement('button');
            addButton.type = 'button';
            addButton.className = 'adm-btn';
            addButton.textContent = 'Добавить поле';
            actions.appendChild(addButton);
            schema.appendChild(actions);

            var fields = document.createElement('div');
            fields.id = 'bv-snippets-fields';
            schema.appendChild(fields);

            this.root.appendChild(schema);

            this.data.forEach(function (field, index) {
                fields.appendChild(self.row(field, index, self.data));
            });

            addButton.onclick = function () {
                self.data.push(createField(self.data.length));
                self.draw();
            };
        },

        row: function (field, index, array) {
            var self = this;
            var row = document.createElement('div');
            row.className = 'bv-snippets-schema-node';
            row.draggable = true;
            row.dataset.fieldId = field.__id || (field.__id = uid());

            row.innerHTML =
                '<div class="bv-snippets-schema-row">' +
                '<span class="bv-snippets-grip">⋮⋮</span>' +
                '<input type="text" data-k="name" placeholder="Название">' +
                '<input type="text" data-k="code" placeholder="CODE">' +
                '<select data-k="type"></select>' +
                '<label><input type="checkbox" data-k="multiple"> multiple</label>' +
                '<label><input type="checkbox" data-k="required"> required</label>' +
                '<button type="button" data-action="settings">⚙</button>' +
                '<button type="button" data-action="duplicate">⧉</button>' +
                '<button type="button" data-action="delete">×</button>' +
                '</div>' +
                '<div class="bv-snippets-field-settings"></div>' +
                '<div class="bv-snippets-children"></div>';

            var nameInput = row.querySelector('[data-k="name"]');
            var codeInput = row.querySelector('[data-k="code"]');
            var typeSelect = row.querySelector('[data-k="type"]');
            var multipleInput = row.querySelector('[data-k="multiple"]');
            var requiredInput = row.querySelector('[data-k="required"]');
            var settings = row.querySelector('.bv-snippets-field-settings');
            var children = row.querySelector('.bv-snippets-children');

            nameInput.value = field.name || '';
            codeInput.value = field.code || '';

            TYPES.forEach(function (type) {
                var option = document.createElement('option');
                option.value = type;
                option.textContent = type;
                typeSelect.appendChild(option);
            });

            typeSelect.value = field.type || 'string';
            multipleInput.checked = !!field.multiple;
            requiredInput.checked = !!field.required;

            nameInput.oninput = function (event) { field.name = event.target.value; };
            codeInput.oninput = function (event) { field.code = event.target.value; };
            multipleInput.onchange = function (event) { field.multiple = event.target.checked; };
            requiredInput.onchange = function (event) { field.required = event.target.checked; };

            typeSelect.onchange = function (event) {
                field.type = event.target.value;
                field.settings = defaults(field.type);
                self.draw();
            };

            row.querySelector('[data-action="delete"]').onclick = function () {
                array.splice(index, 1);
                self.draw();
            };

            row.querySelector('[data-action="duplicate"]').onclick = function () {
                var copy = clone(field);
                copy.__id = uid();
                copy.code = (copy.code || 'field') + '_copy';
                array.splice(index + 1, 0, copy);
                self.draw();
            };

            row.querySelector('[data-action="settings"]').onclick = function () {
                settings.classList.toggle('open');
                renderSettings(field, settings, function () { self.draw(); });
            };

            if (field.type === 'group') {
                children.classList.add('bv-snippets-children--group');
                field.settings = field.settings || defaults('group');
                field.settings.fields = Array.isArray(field.settings.fields) ? field.settings.fields : [];

                field.settings.fields.forEach(function (child, childIndex) {
                    children.appendChild(self.row(child, childIndex, field.settings.fields));
                });

                var addChild = document.createElement('button');
                addChild.type = 'button';
                addChild.className = 'adm-btn';
                addChild.textContent = 'Добавить поле в группу';
                addChild.onclick = function () {
                    field.settings.fields.push(createField(field.settings.fields.length));
                    self.draw();
                };
                children.appendChild(addChild);
            }

            row.addEventListener('dragstart', function (e) {
                e.stopPropagation();
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', String(index));
            });

            row.addEventListener('dragover', function (e) {
                e.preventDefault();
                e.stopPropagation();
            });

            row.addEventListener('drop', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var from = parseInt(e.dataTransfer.getData('text/plain'), 10);
                if (!isNaN(from) && from === index || from < 0 || from >= array.length) return;
                var moved = array.splice(from, 1)[0];
                array.splice(index, 0, moved);
                self.draw();
            });

            return row;
        }
    };

    function renderSettings(field, box, redraw) {
        box.innerHTML = '';
        field.settings = field.settings || defaults(field.type);

        if (field.type === 'list') {
            renderListSettings(field, box);
        } else if (field.type === 'group') {
            var groupLabel = document.createElement('label');
            groupLabel.innerHTML = '<span>Повторяемая группа</span> <input type="checkbox">';
            var groupCheckbox = groupLabel.querySelector('input');
            groupCheckbox.checked = !!field.settings.multiple;
            groupCheckbox.onchange = function (event) {
                field.settings.multiple = event.target.checked;
            };
            box.appendChild(groupLabel);
        } else if (field.type === 'html') {
            var htmlLabel = document.createElement('label');
            htmlLabel.innerHTML = '<span>Высота редактора</span> <input type="number" min="100">';
            var htmlInput = htmlLabel.querySelector('input');
            htmlInput.value = field.settings.height || 240;
            htmlInput.oninput = function (event) {
                field.settings.height = parseInt(event.target.value, 10) || 240;
            };
            box.appendChild(htmlLabel);
        }
        box.classList.add('open');
    }

    function renderListSettings(field, box) {
        var title = document.createElement('div');
        title.innerHTML = '<b>Варианты списка</b>';
        box.appendChild(title);

        var list = document.createElement('div');
        list.className = 'bv-snippets-options';
        box.appendChild(list);

        var addButton = document.createElement('button');
        addButton.type = 'button';
        addButton.className = 'adm-btn';
        addButton.textContent = 'Добавить вариант';
        box.appendChild(addButton);

        field.settings.options = Array.isArray(field.settings.options) ? field.settings.options : [];

        function draw() {
            list.innerHTML = '';
            field.settings.options.forEach(function (option, index) {
                var item = document.createElement('div');
                item.className = 'bv-snippets-option';
                item.innerHTML = '<input type="text" placeholder="value"><input type="text" placeholder="label"><button type="button">×</button>';
                var valueInput = item.children[0];
                var labelInput = item.children[1];
                var deleteButton = item.children[2];

                valueInput.value = option.value || '';
                labelInput.value = option.label || '';

                valueInput.oninput = function (event) { option.value = event.target.value; };
                labelInput.oninput = function (event) { option.label = event.target.value; };
                deleteButton.onclick = function () {
                    field.settings.options.splice(index, 1);
                    draw();
                };
                list.appendChild(item);
            });
        }

        addButton.onclick = function () {
            field.settings.options.push({ value: '', label: '' });
            draw();
        };

        draw();
    }
})();
