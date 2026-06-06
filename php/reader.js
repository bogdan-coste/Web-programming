    class Proiect {
    constructor(id, nume, status) {
    this.id = id;
    this.nume = nume;
    this.status = status;
}

    genereazaHTML() {
    return `
            <div class="kanban-item" draggable="true" id="task-${this.id}">
                ${this.nume}
            </div>
        `;
}
}

    $(function() {
    let proiecteInstantiate = [];

    function dataRead() {
    $.getJSON("date.json", function(data) {
    proiecteInstantiate = data.map(item => new Proiect(item.id, item.nume, item.status));

    $('.kanban-column .kanban-item').remove();

    proiecteInstantiate.forEach(p => {
    let coloanaId = p.status.toLowerCase().replace(/\s+/g, '');

    let $targetColumn = $('#' + coloanaId);
    if ($targetColumn.length) {
    $targetColumn.append(p.genereazaHTML());
}
});
}).fail(function() {
    console.error("Cannot read the json");
});
}

    dataRead();

    $(document).on('dragstart', '.kanban-item', function(ev) {
    ev.originalEvent.dataTransfer.setData("text", this.id);
});

    $(document).on('dragover dragenter', '.kanban-column', function(ev) {
    ev.preventDefault();
    $(this).addClass('drag-over');
});

    $(document).on('dragleave', '.kanban-column', function(ev) {
    if (!$(ev.relatedTarget).closest('.kanban-column').is(this)) {
    $(this).removeClass('drag-over');
}
});

    $(document).on('drop', '.kanban-column', function(ev) {
    ev.preventDefault();
    const $coloana = $(ev.target).closest('.kanban-column');
    $coloana.removeClass('drag-over');
    const taskId = ev.originalEvent.dataTransfer.getData("text");
    if (taskId) {
    $coloana.append($('#' + taskId));
}
});
});
