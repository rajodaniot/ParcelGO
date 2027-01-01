const input = document.querySelector('input[name="photo"]');

input.addEventListener('change', () => {
  const file = input.files[0];
  if (!file) return;

  const img = document.createElement('img');
  img.src = URL.createObjectURL(file);
  img.alt = 'Photo preview';
  img.style.cssText = 'width:130px;height:130px;border-radius:50%;object-fit:cover';

  document.querySelector('.profile .avatar, .profile img').replaceWith(img);
});