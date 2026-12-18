const format = document.querySelector('#editor select');
function showFields() {
    const pdf = format.value === 'pdf';
    const video = format.value === 'video';
    const text = document.querySelector('#text textarea');
    document.querySelector('#text').hidden = pdf;
    document.querySelector('#file').hidden = !pdf;
    document.querySelector('#file input').disabled = !pdf;
    document.querySelector('#text span').textContent = video ? 'YouTube link' : 'Lesson text';
    text.required = !pdf;
    text.rows = video ? 2 : 6;
}
format.addEventListener('change', showFields);
showFields();
