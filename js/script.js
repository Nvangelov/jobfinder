const modal = document.getElementById('detailModal');
const modalTitle = document.getElementById('modalTitle');
const modalDescription = document.getElementById('modalDescription');
const modalPrice = document.getElementById('modalPrice');
const modalContractor = document.getElementById('modalContractor');
const closeModal = document.getElementById('closeModal');
const modalCloseBtn = document.getElementById('modalCloseBtn');
const viewButtons = document.querySelectorAll('.view-detail');
const actionButtons = document.querySelectorAll('.action-btn');
const categoryFilter = document.getElementById('categoryFilter');
const searchInput = document.getElementById('searchInput');
const jobCards = document.querySelectorAll('.job-card');

function openModal(card) {
  if (!modal || !modalTitle || !modalDescription) return;
  modalTitle.textContent = card.dataset.title || 'Обява';
  modalDescription.textContent = card.dataset.description || 'Няма описание.';
  if (modalPrice) modalPrice.textContent = card.dataset.price || '';
  if (modalContractor) modalContractor.textContent = card.dataset.contractor || 'Няма информация';
  modal.classList.add('active');
}

function closeCurrentModal() {
  if (!modal) return;
  modal.classList.remove('active');
}

function filterJobs() {
  const category = categoryFilter ? categoryFilter.value : 'all';
  const query = searchInput ? searchInput.value.trim().toLowerCase() : '';

  jobCards.forEach(card => {
    const cardCategory = card.dataset.category || '';
    const title = card.dataset.title ? card.dataset.title.toLowerCase() : '';
    const description = card.dataset.description ? card.dataset.description.toLowerCase() : '';
    const matchesCategory = category === 'all' || cardCategory === category;
    const matchesSearch = query === '' || title.includes(query) || description.includes(query);
    card.style.display = matchesCategory && matchesSearch ? 'grid' : 'none';
  });
}

viewButtons.forEach(button => {
  button.addEventListener('click', () => {
    const card = button.closest('.job-card');
    if (!card) return;
    openModal(card);
  });
});

if (closeModal) {
  closeModal.addEventListener('click', closeCurrentModal);
}

if (modalCloseBtn) {
  modalCloseBtn.addEventListener('click', closeCurrentModal);
}

if (modal) {
  window.addEventListener('click', event => {
    if (event.target === modal) {
      closeCurrentModal();
    }
  });
}

actionButtons.forEach(button => {
  button.addEventListener('click', () => {
    const contactSection = document.querySelector('#contact');
    if (contactSection) {
      contactSection.scrollIntoView({ behavior: 'smooth' });
    }
  });
});

if (categoryFilter) {
  categoryFilter.addEventListener('change', filterJobs);
}

if (searchInput) {
  searchInput.addEventListener('input', filterJobs);
}

const learnMoreBtn = document.getElementById('learnMoreBtn');
if (learnMoreBtn) {
  learnMoreBtn.addEventListener('click', () => {
    const serviceSection = document.querySelector('#services');
    if (serviceSection) serviceSection.scrollIntoView({ behavior: 'smooth' });
  });
}

const aboutLink = document.querySelector('a[href="#about"]');

if (aboutLink) {
  aboutLink.addEventListener('click', (event) => {
    event.preventDefault(); // Спираме фабричното закриване
    
    const aboutSection = document.querySelector('#about');
    const header = document.querySelector('.site-header');
    
    if (aboutSection) {
      // Вземаме точното разстояние от върха на страницата до секцията
      const elementPosition = aboutSection.getBoundingClientRect().top + window.pageYOffset;
      
      // Вземаме динамично височината на хедъра (обикновено около 70-80px)
      const headerHeight = header ? header.offsetHeight : 0;
      
      // Изчисляваме точната позиция (добавяме и 20px допълнителен въздух/padding за естетика)
      const offsetPosition = elementPosition - headerHeight - 20;

      // Скролираме прецизно до пикселната координата
      window.scrollTo({
        top: offsetPosition,
        behavior: 'smooth'
      });
    }
  });
}