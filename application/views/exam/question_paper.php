<section class="panel">
    <header class="panel-heading"><h2 class="panel-title">Question Paper</h2></header>
    <div class="panel-body">
        <?php if (count($branches) > 1): ?>
            <form action="<?= base_url('question_paper') ?>" method="get" class="form-inline mb-md">
                <label for="paper-branch">Branch</label>
                <select class="form-control" name="branch_id" id="paper-branch" required>
                    <option value="">Select branch</option>
                    <?php foreach ($branches as $branch): ?>
                        <option value="<?= (int) $branch['id'] ?>" <?= $branch_id == $branch['id'] ? 'selected' : '' ?>><?= html_escape($branch['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-default">Load branch</button>
            </form>
        <?php endif; ?>
        <?php if ($school !== ''): ?>
            <h3><?= html_escape($school) ?></h3>
        <?php endif; ?>
        <?php if ($classes): ?>
            <?php if ($papers): ?>
                <form method="get" action="<?= base_url('question_paper') ?>" class="form-inline mb-md">
                    <input type="hidden" name="branch_id" value="<?= (int) $branch_id ?>">
                    <label for="saved-paper">My saved papers</label>
                    <select id="saved-paper" name="paper_id" class="form-control">
                        <option value="">New paper</option>
                        <?php foreach ($papers as $paper): ?>
                            <?php $group = $classes[$paper['class_id']]; ?>
                            <option value="<?= (int) $paper['id'] ?>" <?= $selectedPaper && $paper['id'] == $selectedPaper['id'] ? 'selected' : '' ?>>
                                <?= html_escape(implode(' · ', array($paper['exam_title'], $paper['subject'], $group['name'], $group['sections'][$paper['section_id']], $paper['created_at']))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-default">Open</button>
                </form>
            <?php endif; ?>
            <?= form_open('question_paper?branch_id=' . (int) $branch_id, array('id' => 'paper-editor')) ?>
                <input type="hidden" name="questions" id="paper-data">
                <div class="row">
                    <div class="col-sm-4 form-group">
                        <label for="paper-exam">Exam title</label>
                        <input class="form-control" id="paper-exam" name="exam_title" maxlength="200" value="<?= html_escape($selectedPaper['exam_title'] ?? '') ?>" placeholder="e.g. Half-Yearly Examination" required>
                    </div>
                    <div class="col-sm-4 form-group">
                        <label for="paper-subject">Subject</label>
                        <input class="form-control" id="paper-subject" name="subject" maxlength="200" value="<?= html_escape($selectedPaper['subject'] ?? '') ?>" required>
                    </div>
                    <div class="col-sm-4 form-group">
                        <label for="paper-group">Class and section</label>
                        <select class="form-control" id="paper-group" name="paper_group" required>
                            <option value="">Select class and section</option>
                            <?php foreach ($classes as $classId => $class): ?>
                                <optgroup label="<?= html_escape($class['name']) ?>">
                                    <?php foreach ($class['sections'] as $sectionId => $name): ?>
                                        <option value="<?= (int) $classId ?>-<?= (int) $sectionId ?>" data-class="<?= html_escape($class['name']) ?>" data-section="<?= html_escape($name) ?>"><?= html_escape($class['name'] . ' / ' . $name) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div id="paper-questions"></div>
                <div class="mt-md">
                    <button type="button" class="btn btn-default" id="add-question">Add question</button>
                    <button class="btn btn-primary">Preview A4 paper</button>
                    <?php if ($canSave): ?>
                        <button class="btn btn-success" id="save-paper"><?= $selectedPaper ? 'Save as new copy' : 'Save paper' ?></button>
                    <?php endif; ?>
                </div>
            </form>
        <?php elseif ($school !== ''): ?>
            <p>No class with an assigned section is available for this branch.</p>
        <?php elseif (!$branches): ?>
            <p>No branch is available.</p>
        <?php endif; ?>
    </div>
</section>
<?php if ($classes): ?>
<template id="question-row">
    <div class="well well-sm mt-md">
        <label class="question-label"></label>
        <textarea rows="3" class="form-control question-text" required></textarea>
        <div class="form-inline mt-sm">
            <label>Marks (optional) <input type="number" class="form-control question-marks" min="0" max="1000" step="0.5"></label>
            <button type="button" class="btn btn-default remove-question">Remove question</button>
        </div>
    </div>
</template>
<template id="paper-preview">
    <style>
        @page { size: A4 portrait; margin: 16mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #eceff1; color: #17212b; font: 12pt/1.55 Georgia, serif; }
        nav { max-width: 210mm; margin: 12px auto; text-align: right; }
        button { padding: 8px 16px; cursor: pointer; }
        article { max-width: 210mm; min-height: 297mm; margin: auto; padding: 16mm; background: white; overflow-wrap: anywhere; }
        header { border-bottom: 2px solid; margin-bottom: 1.5em; padding-bottom: .75em; break-inside: avoid; }
        h1, h2 { text-align: center; margin: 0 0 .35em; line-height: 1.25; }
        h1 { font-size: 21pt; }
        h2 { font-size: 15pt; font-weight: normal; }
        .details { display: flex; justify-content: space-between; flex-wrap: wrap; gap: .3em 1em; margin-top: 1em; }
        ol { margin: 0; padding-left: 2.5em; }
        li { padding-left: .4em; margin-bottom: 1em; white-space: pre-wrap; break-inside: avoid; }
        li::marker { font-weight: bold; }
        .marks { float: right; margin-left: 1em; }
        @media print {
            nav { display: none; }
            body { background: white; color: black; }
            article { padding: 0; margin: 0; min-height: 0; max-width: none; }
        }
    </style>
    <nav><button type="button">Print / Save PDF</button></nav>
    <article>
        <header>
            <h1><?= html_escape($school) ?></h1>
            <h2></h2>
            <div class="details"><span class="group"></span><span class="subject"></span><span class="total"></span></div>
        </header>
        <ol></ol>
    </article>
</template>
<script>
(function () {
    const questions = document.getElementById('paper-questions');
    let nextId = 0;

    function renumber() {
        Array.from(questions.children).forEach(function (row, index) {
            row.querySelector('label').textContent = 'Question ' + (index + 1);
            row.querySelector('button').disabled = questions.children.length === 1;
        });
    }

    function addQuestion() {
        const row = document.getElementById('question-row').content.firstElementChild.cloneNode(true);
        const field = row.querySelector('textarea');
        field.id = 'question-text-' + (++nextId);
        row.querySelector('label').htmlFor = field.id;
        row.querySelector('button').onclick = function () {
            row.remove();
            renumber();
        };
        questions.appendChild(row);
        renumber();
        return field;
    }

    <?php if ($selectedPaper): ?>
    document.getElementById('paper-group').value = '<?= (int) $selectedPaper['class_id'] ?>-<?= (int) $selectedPaper['section_id'] ?>';
    const saved = <?= json_encode(json_decode($selectedPaper['questions']), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    for (const question of saved) {
        const field = addQuestion();
        field.value = question.text;
        field.parentElement.querySelector('.question-marks').value = question.marks;
    }
    <?php else: ?>
    addQuestion();
    <?php endif; ?>
    document.getElementById('add-question').onclick = function () { addQuestion().focus(); };
    document.getElementById('paper-editor').onsubmit = function (event) {
        event.preventDefault();
        for (const field of this.querySelectorAll('input[required], textarea')) {
            if (!field.value.trim()) {
                field.value = '';
                field.reportValidity();
                return;
            }
        }
        if (event.submitter && event.submitter.id === 'save-paper') {
            const rows = Array.from(questions.children, row => ({
                text: row.querySelector('textarea').value,
                marks: row.querySelector('.question-marks').value
            }));
            document.getElementById('paper-data').value = JSON.stringify(rows);
            event.submitter.disabled = true;
            this.submit();
            return;
        }
        const preview = window.open('', '_blank');
        if (!preview) {
            window.alert('Allow pop-ups to open the question paper preview.');
            return;
        }
        preview.opener = null;
        const doc = preview.document;
        const title = document.getElementById('paper-exam').value.trim();
        const subject = document.getElementById('paper-subject').value.trim();
        const group = document.getElementById('paper-group').selectedOptions[0].dataset;
        doc.title = title + ' - ' + subject;
        doc.body.appendChild(doc.importNode(document.getElementById('paper-preview').content, true));
        doc.querySelector('h2').textContent = title;
        doc.querySelector('.subject').textContent = 'Subject: ' + subject;
        doc.querySelector('.group').textContent = 'Class: ' + group.class + '   /   Section: ' + group.section;
        let total = 0;
        let allMarked = true;
        for (const row of questions.children) {
            const item = doc.createElement('li');
            const marks = row.querySelector('.question-marks').value;
            if (marks !== '') {
                const score = doc.createElement('strong');
                score.className = 'marks';
                score.textContent = '[' + marks + ']';
                item.appendChild(score);
                total += Number(marks);
            } else {
                allMarked = false;
            }
            item.appendChild(doc.createTextNode(row.querySelector('textarea').value.trim()));
            doc.querySelector('ol').appendChild(item);
        }
        if (allMarked) doc.querySelector('.total').textContent = 'Total marks: ' + total;
        doc.querySelector('button').onclick = function () { preview.print(); };
    };
})();
</script>
<?php endif; ?>
