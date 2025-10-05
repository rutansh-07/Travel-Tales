document.addEventListener("DOMContentLoaded", () => {
    const faqData = [
        { question: "What is DOM?", answer: "DOM stands for Document Object Model." },
        {
            question: "How to add event listeners?", answer: "Use addEventListener method on a DOM element." }];
    const faqContainer = document.getElementById("faq-container");
    faqData.forEach((item) => {
        const faqItem = document.createElement("div");
        faqItem.classList.add("faq-item");
        const question = document.createElement("div");
        question.classList.add("faq-question");
        question.textContent = item.question;
        const answer = document.createElement("div");
        answer.classList.add("faq-answer");
        answer.textContent = item.answer;
        question.addEventListener("click", () => {
            answer.style.display = answer.style.display === "block" ? "none" : "block";
        });
        faqItem.appendChild(question);
        faqItem.appendChild(answer);
        faqContainer.appendChild(faqItem);
    });
    document.getElementById("closePopup").addEventListener("click", () => {
        document.getElementById("notification").style.display = "none";
    });
});