document.querySelector('[name=password]').addEventListener('input', ({target}) => {
    const value = target.value;
    document.querySelector('meter').value = value.length < 8 ? 0 :
        1 + Number(value.length >= 12) + Number(/\d/.test(value)) + Number(/[^a-z0-9]/i.test(value));
});
