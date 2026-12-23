"use strict";

const dateField = document.querySelector("[data-booking-date]");
const timeField = document.querySelector("[data-booking-time]");
const searchForm = document.querySelector("[data-search]");
const results = document.querySelector("[data-search-results]");
const searchUpdate = document.querySelector("[data-search-update]");
let dateRequest;

if (dateField && timeField && searchForm) {
    const submitSearch = () => {
        if (results && searchUpdate) {
            results.classList.add("is-loading");
            searchUpdate.hidden = false;
        }
        searchForm.requestSubmit();
    };
    searchForm.addEventListener("change", (event) => {
        if (event.target !== dateField) {
            submitSearch();
        }
    });
    dateField.addEventListener("change", async () => {
        dateRequest?.abort();
        const request = new AbortController();
        dateRequest = request;
        const button = searchForm.querySelector("button");
        button.disabled = true;
        try {
            const query = new URLSearchParams({ page: "slots", date: dateField.value });
            const response = await fetch("?" + query, { signal: request.signal });
            if (!response.ok) {
                throw new Error("Unable to load time slots");
            }
            const times = await response.json();
            const options = times.map((time) => new Option(time + " น.", time));
            timeField.replaceChildren(...(options.length ? options : [new Option("ไม่มีรอบเปิดจอง", "")]));
            button.disabled = false;
            submitSearch();
        } catch (error) {
            if (error.name !== "AbortError") {
                timeField.replaceChildren(new Option("ค้นหาเพื่อโหลดรอบจอง", ""));
            }
        } finally {
            if (dateRequest === request) {
                button.disabled = false;
            }
        }
    });
}

const closureForm = document.querySelector("[data-closure-form]");
const closureTimes = document.querySelector("[data-closure-times]");

if (closureForm && closureTimes) {
    const refreshClosureForm = () => {
        const needsTime = closureForm.querySelector("[data-closure-mode]:checked")?.value === "time";
        closureTimes.hidden = !needsTime;
        closureTimes.querySelectorAll("input").forEach((input) => {
            input.disabled = !needsTime;
            input.required = needsTime;
        });
    };
    closureForm.querySelectorAll("[data-closure-mode]").forEach((input) => input.addEventListener("change", refreshClosureForm));
    refreshClosureForm();
}

document.querySelectorAll("[data-password-toggle]").forEach((toggle) => {
    const field = document.getElementById(toggle.getAttribute("aria-controls"));
    if (!field) {
        return;
    }
    toggle.hidden = false;
    toggle.addEventListener("click", () => {
        const revealed = field.type === "password";
        field.type = revealed ? "text" : "password";
        toggle.classList.toggle("revealed", revealed);
        toggle.setAttribute("aria-label", (revealed ? "ซ่อน" : "แสดง") + toggle.dataset.passwordLabel);
    });
});

const authForm = document.querySelector("[data-auth-form]");
if (authForm) {
    const fields = [...authForm.querySelectorAll(".auth-field input")];
    const password = authForm.elements.namedItem("password");
    const confirmation = authForm.elements.namedItem("password_confirmation");
    const bytes = new TextEncoder();
    authForm.noValidate = true;

    const validate = (field) => {
        const value = field.value;
        let error = "";
        if (field.name === "email" && (!value.trim() || field.validity.typeMismatch)) {
            error = "กรอกอีเมลในรูปแบบที่ถูกต้อง";
        } else if (field.name === "name" && !value.trim()) {
            error = "กรอกชื่อ - นามสกุล";
        } else if (field.name === "phone" && !/^\d{9,10}$/.test(value.replace(/[\s-]/g, ""))) {
            error = "กรอกเบอร์โทรศัพท์ 9–10 หลัก";
        } else if (field.name === "password" && !value) {
            error = "กรอกรหัสผ่าน";
        } else if (field.name === "password" && bytes.encode(value).length > 72) {
            error = "รหัสผ่านยาวเกินกำหนด";
        } else if (field === password && confirmation && Array.from(value).length < 8) {
            error = "ใช้รหัสผ่านอย่างน้อย 8 ตัวอักษร";
        } else if (field === confirmation && (!value || value !== password.value)) {
            error = "กรอกรหัสผ่านยืนยันให้ตรงกัน";
        }
        const message = document.getElementById(field.id + "-error");
        message.textContent = error;
        message.hidden = !error;
        field.setAttribute("aria-invalid", error ? "true" : "false");
        return !error;
    };

    fields.forEach((field) => {
        field.addEventListener("input", () => {
            if (field.getAttribute("aria-invalid") === "true") {
                validate(field);
            }
            if (field === password && confirmation?.getAttribute("aria-invalid") === "true") {
                validate(confirmation);
            }
        });
    });
    authForm.addEventListener("submit", (event) => {
        const invalidFields = fields.filter((field) => !validate(field));
        if (invalidFields.length) {
            event.preventDefault();
            invalidFields[0].focus();
        }
    });
}

document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll("[data-autosubmit]").forEach((field) => {
    field.addEventListener("change", () => field.form?.requestSubmit());
});

document.querySelectorAll("[data-counter]").forEach((field) => {
    const output = field.parentElement.querySelector("[data-counter-output]");
    if (!output) {
        return;
    }
    const refresh = () => {
        output.textContent = Array.from(field.value).length + " / " + field.maxLength;
    };
    field.addEventListener("input", refresh);
    refresh();
});

document.querySelectorAll("[data-countdown]").forEach((element) => {
    const deadline = new Date(element.dataset.countdown).getTime();
    const tick = () => {
        const left = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
        const hours = Math.floor(left / 3600);
        const minutes = String(Math.floor((left % 3600) / 60)).padStart(2, "0");
        const seconds = String(left % 60).padStart(2, "0");
        element.textContent = (hours ? String(hours).padStart(2, "0") + ":" : "") + minutes + ":" + seconds;
        if (left === 0) {
            clearInterval(timer);
            setTimeout(() => location.reload(), 1500);
        }
    };
    const timer = setInterval(tick, 1000);
    tick();
});

document.querySelectorAll("[data-preview]").forEach((input) => {
    const label = input.closest("label");
    const image = label?.querySelector("[data-preview-target]");
    const empty = label?.querySelector("[data-preview-empty]");
    if (!image) {
        return;
    }
    input.addEventListener("change", () => {
        const file = input.files?.[0];
        if (image.src) {
            URL.revokeObjectURL(image.src);
        }
        image.hidden = !file;
        if (empty) {
            empty.hidden = Boolean(file);
        }
        if (file) {
            image.src = URL.createObjectURL(file);
            image.alt = "ตัวอย่างสลิป " + file.name;
        }
    });
});

document.querySelectorAll("[data-stepper]").forEach((stepper) => {
    const input = stepper.querySelector("input");
    stepper.querySelectorAll("[data-step]").forEach((button) => {
        button.addEventListener("click", () => {
            const next = (Number(input.value) || 0) + Number(button.dataset.step);
            input.value = String(Math.min(Number(input.max), Math.max(Number(input.min), next)));
        });
    });
});
