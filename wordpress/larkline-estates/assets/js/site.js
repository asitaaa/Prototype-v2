(function () {
	"use strict";

	/* The signed-in strip sits above the header, and both the body's top
	   padding and the header's offset are set from its height. Its height
	   depends on its own content and on how it wraps, so it is measured
	   rather than assumed. */
	var strip = document.querySelector(".account-strip");

	if (strip) {
		var apply = function () {
			document.documentElement.style.setProperty(
				"--account-strip",
				strip.offsetHeight + "px"
			);
		};

		apply();

		if (window.ResizeObserver) {
			new ResizeObserver(apply).observe(strip);
		} else {
			window.addEventListener("resize", apply);
		}

		window.addEventListener("load", apply);
	}
})();

/* Larkline Estates: site behaviour.
   No library. Scroll work is passive and batched into requestAnimationFrame. */
(function () {
	"use strict";

	/* ---------- Mobile menu: close after a link is chosen ---------- */
	(function () {
		var toggle = document.getElementById("nav-toggle");
		if (!toggle) return;
		var panel = document.querySelector(".nav-panel");
		if (!panel) return;
		panel.addEventListener("click", function (e) {
			if (e.target.closest("a")) toggle.checked = false;
		});
		document.addEventListener("keydown", function (e) {
			if (e.key === "Escape" && toggle.checked) {
				toggle.checked = false;
				toggle.focus();
			}
		});
	})();

	/* ---------- Header theme + back to top ----------
	   The menu strip takes the theme of the section under it. */
	(function () {
		var bar = document.querySelector("[data-site-bar]");
		var toTop = document.querySelector("[data-to-top]");
		if (!bar && !toTop) return;
		var sections = Array.prototype.slice.call(document.querySelectorAll("[data-header]"));
		var ticking = false;

		function update() {
			ticking = false;
			if (bar) {
				var probe = bar.offsetHeight / 2;
				var theme = "light";
				for (var i = 0; i < sections.length; i++) {
					var r = sections[i].getBoundingClientRect();
					if (r.top <= probe && r.bottom > probe) theme = sections[i].getAttribute("data-header");
				}
				bar.setAttribute("data-theme", theme);
				bar.setAttribute("data-at-top", window.scrollY < 8 ? "true" : "false");
			}
			if (toTop) {
				toTop.setAttribute("data-visible", window.scrollY > window.innerHeight * 0.8 ? "true" : "false");
			}
		}
		function request() {
			if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
		}
		window.addEventListener("scroll", request, { passive: true });
		window.addEventListener("resize", request, { passive: true });
		if (toTop) {
			toTop.addEventListener("click", function () {
				var still = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
				window.scrollTo({ top: 0, behavior: still ? "auto" : "smooth" });
			});
		}
		update();
	})();

	/* ---------- Sticky overlap stack ----------
	   Positions come from the layout, not from the moving layers, so the
	   transforms never skew the maths. */
	(function () {
		var stack = document.querySelector("[data-stack]");
		if (!stack) return;
		var layers = Array.prototype.slice.call(stack.children).filter(function (el) {
			return el.classList.contains("stack-panel") || el.classList.contains("stack-layer");
		});
		if (!layers.length) return;
		var ticking = false;

		function clamp(v) { return v < 0 ? 0 : (v > 1 ? 1 : v); }

		function update() {
			ticking = false;
			var vh = window.innerHeight;
			var y = stack.getBoundingClientRect().top;
			var tops = [];
			for (var i = 0; i < layers.length; i++) { tops.push(y); y += layers[i].offsetHeight; }
			for (var j = 0; j < layers.length; j++) {
				var el = layers[j];
				var q = clamp((vh - tops[j]) / vh);
				if (el.hasAttribute("data-enter")) {
					var lift = q > 0 ? Math.max(tops[j], 0) : 0;
					el.style.setProperty("--q", q.toFixed(3));
					el.style.setProperty("--lift", lift.toFixed(1) + "px");
				}
				if (j > 0) {
					var prev = layers[j - 1];
					if (prev.classList.contains("stack-panel")) prev.style.setProperty("--p", q.toFixed(3));
				}
			}
		}
		function request() {
			if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
		}
		window.addEventListener("scroll", request, { passive: true });
		window.addEventListener("resize", request, { passive: true });
		update();
	})();

	/* ---------- Count-up numbers ----------
	   The final value stays in the HTML; this only animates it once, so the
	   text is always there for search engines and translation plugins. */
	(function () {
		var els = Array.prototype.slice.call(document.querySelectorAll("[data-count]"));
		if (!els.length || !("IntersectionObserver" in window)) return;
		if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

		var re = /^([^\d-]*)(-?\d[\d,]*(?:\.\d+)?)([\s\S]*)$/;
		var DURATION = 1600, STAGGER = 150;
		var items = [];

		els.forEach(function (el) {
			var text = el.textContent.trim();
			var m = text.match(re);
			if (!m) return;
			var num = m[2];
			items.push({
				el: el, text: text, html: el.innerHTML, prefix: m[1], suffix: m[3],
				target: parseFloat(num.replace(/,/g, "")),
				decimals: num.indexOf(".") < 0 ? 0 : num.split(".")[1].length,
				grouped: num.indexOf(",") >= 0,
				state: "idle", value: null
			});
		});
		if (!items.length) return;

		function format(item, v) {
			return v.toLocaleString("en-US", {
				minimumFractionDigits: item.decimals,
				maximumFractionDigits: item.decimals,
				useGrouping: item.grouped
			});
		}
		function prime(item) {
			if (item.state !== "idle") return;
			item.state = "primed";
			item.el.setAttribute("aria-label", item.text);
			var wrap = document.createElement("span");
			wrap.setAttribute("aria-hidden", "true");
			item.value = document.createElement("span");
			item.value.textContent = format(item, 0);
			wrap.appendChild(document.createTextNode(item.prefix));
			wrap.appendChild(item.value);
			wrap.appendChild(document.createTextNode(item.suffix));
			item.el.textContent = "";
			item.el.appendChild(wrap);
		}
		function run(item, delay) {
			prime(item);
			if (item.state !== "primed") return;
			item.state = "running";
			setTimeout(function () {
				var start = null;
				function frame(now) {
					if (start === null) start = now;
					var t = Math.min((now - start) / DURATION, 1);
					var eased = 1 - Math.pow(1 - t, 3);
					item.value.textContent = format(item, item.target * eased);
					if (t < 1) { window.requestAnimationFrame(frame); return; }
					item.el.innerHTML = item.html;
					item.el.removeAttribute("aria-label");
					item.state = "done";
				}
				window.requestAnimationFrame(frame);
			}, delay);
		}
		function find(el) {
			for (var i = 0; i < items.length; i++) if (items[i].el === el) return items[i];
			return null;
		}
		var primer = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (!e.isIntersecting) return;
				var it = find(e.target);
				if (it) prime(it);
				primer.unobserve(e.target);
			});
		}, { threshold: 0 });
		var starter = new IntersectionObserver(function (entries) {
			var batch = 0;
			entries.forEach(function (e) {
				if (!e.isIntersecting) return;
				var it = find(e.target);
				if (it) run(it, batch++ * STAGGER);
				starter.unobserve(e.target);
			});
		}, { threshold: 0.4 });
		items.forEach(function (it) { primer.observe(it.el); starter.observe(it.el); });
	})();

	/* ---------- Virtual tour ----------
	   A link under the floor plan opens the rooms, one photo at a time. The
	   dialog is native: the browser owns focus, Esc and the back gesture. */
	(function () {
		var dialog = document.getElementById("tour-dialog");
		if (!dialog) return;
		var photo = dialog.querySelector("[data-tour-photo]");
		var nativeCommand = "commandForElement" in HTMLButtonElement.prototype;
		var open = document.querySelector("[data-tour-open]");
		var close = dialog.querySelector("[data-tour-close]");

		/* Browsers without invoker commands need the dialog driven by hand. */
		if (open && !nativeCommand) open.addEventListener("click", function () { dialog.showModal(); });
		if (close && !nativeCommand) close.addEventListener("click", function () { dialog.close(); });

		/* Safari has no closedby yet, so clicking outside the panel is added here. */
		if (!("closedBy" in HTMLDialogElement.prototype)) {
			var pressedOutside = false;
			var outside = function (e) {
				var r = dialog.getBoundingClientRect();
				return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
			};
			dialog.addEventListener("pointerdown", function (e) { pressedOutside = outside(e); });
			dialog.addEventListener("pointerup", function (e) { if (pressedOutside && outside(e)) dialog.close(); });
		}

		dialog.querySelectorAll("[data-tour-stop]").forEach(function (btn) {
			btn.addEventListener("click", function () {
				var src = btn.getAttribute("data-src");
				if (!src || !photo) return;
				dialog.querySelectorAll("[data-tour-stop]").forEach(function (b) { b.removeAttribute("data-active"); });
				btn.setAttribute("data-active", "true");
				/* srcset would keep the old candidates, so clear it before the swap. */
				photo.removeAttribute("srcset");
				photo.removeAttribute("sizes");
				photo.src = src;
				photo.alt = btn.getAttribute("data-alt") || "";
			});
		});
	})();

	/* ---------- Floor plan: point at a room to see it furnished ----------
	   Hover, focus or tap a room on the plan. Tapping the same room again lets
	   it go, so a touch visitor can get back to the resting state. */
	(function () {
		var plan = document.querySelector("[data-plan]");
		if (!plan) return;
		var img = plan.querySelector("[data-plan-img]");
		var media = plan.querySelector(".plan-preview-media");
		var titleEl = plan.querySelector("[data-plan-title]");
		var textEl = plan.querySelector("[data-plan-text]");
		if (!img || !titleEl || !textEl) return;

		var spots = Array.prototype.slice.call(plan.querySelectorAll(".plan-spot"));
		if (!spots.length) return;

		var rest = { src: img.getAttribute("src"), srcset: img.getAttribute("srcset"), alt: img.getAttribute("alt"), title: titleEl.textContent, text: textEl.textContent };
		var current = null;
		var pinned = null;
		var timer = null;

		/* Preload, so the swap is instant the first time a room is pointed at. */
		spots.forEach(function (s) { var pre = new Image(); pre.src = s.getAttribute("data-src"); });

		function paint(key) {
			if (key === current) return;
			current = key;
			var spot = key === null ? null : spots[key];
			var src, srcset, alt, title, text;

			if (spot) {
				src = spot.getAttribute("data-src");
				srcset = null;
				title = spot.getAttribute("data-label");
				text = spot.getAttribute("data-note");
				alt = title;
			} else {
				src = rest.src; srcset = rest.srcset; alt = rest.alt; title = rest.title; text = rest.text;
			}

			if (media) {
				media.setAttribute("data-swapping", "true");
				window.clearTimeout(timer);
				timer = window.setTimeout(function () { media.removeAttribute("data-swapping"); }, 30);
			}

			img.removeAttribute("srcset");
			img.removeAttribute("sizes");
			if (srcset) img.setAttribute("srcset", srcset);
			img.src = src;
			img.alt = alt || "";
			titleEl.textContent = title || "";
			textEl.textContent = text || "";

			spots.forEach(function (s, i) {
				if (i === key) s.setAttribute("data-active", "true");
				else s.removeAttribute("data-active");
			});
		}

		spots.forEach(function (spot, i) {
			spot.addEventListener("mouseenter", function () { paint(i); });
			spot.addEventListener("focus", function () { paint(i); });
			spot.addEventListener("click", function () {
				pinned = (pinned === i) ? null : i;
				paint(pinned === null ? null : i);
			});
		});

		plan.addEventListener("mouseleave", function () { paint(pinned); });
		plan.addEventListener("focusout", function (e) {
			if (!plan.contains(e.relatedTarget)) paint(pinned);
		});
	})();

	/* ---------- Mortgage calculator: the corner pill and the menu link open
	   the same floating panel, close returns it to the pill ---------- */
	(function () {
		var calc = document.querySelector("[data-calc]");
		if (!calc) return;

		var pill = calc.querySelector("[data-calc-open]");
		var panel = calc.querySelector(".calc-panel");
		var amount = calc.querySelector("[data-calc-amount]");
		var loanOut = calc.querySelector("[data-calc-loan]");
		var termOut = calc.querySelector("[data-calc-term]");
		var price = calc.querySelector("[data-calc-price]");
		var down = calc.querySelector("[data-calc-down]");
		var rate = calc.querySelector("[data-calc-rate]");
		var years = calc.querySelector("[data-calc-years]");
		var navToggle = document.getElementById("nav-toggle");
		var money = new Intl.NumberFormat("en-US", { style: "currency", currency: "USD", maximumFractionDigits: 0 });

		function num(el, fallback) {
			var value = parseFloat(el.value);
			return isFinite(value) && value >= 0 ? value : fallback;
		}

		/* The standard amortising payment. A 0% rate has no interest term to
		   divide by, so it is the loan spread evenly over the months.
		   Only numbers are written from here: every word a visitor reads is in
		   the HTML, where it can be edited and translated. */
		function update() {
			var total = num(price, 0);
			var deposit = Math.min(num(down, 0), total);
			var loan = total - deposit;
			var months = Math.max(Math.round(num(years, 30)), 1) * 12;
			var monthlyRate = num(rate, 0) / 100 / 12;
			var payment = monthlyRate > 0
				? loan * monthlyRate / (1 - Math.pow(1 + monthlyRate, -months))
				: loan / months;

			amount.textContent = money.format(payment);
			loanOut.textContent = money.format(loan);
			termOut.textContent = months;
		}

		function setOpen(open) {
			calc.setAttribute("data-open", open ? "true" : "false");
			pill.setAttribute("aria-expanded", open ? "true" : "false");
		}

		function open() {
			setOpen(true);
			if (navToggle) navToggle.checked = false;
			price.focus();
			price.select();
		}

		function close() {
			setOpen(false);
			pill.focus();
		}

		pill.addEventListener("click", open);
		calc.querySelector("[data-calc-close]").addEventListener("click", close);

		[price, down, rate, years].forEach(function (input) {
			input.addEventListener("input", update);
		});

		/* Any link to the panel opens it instead of jumping to it. The menu item
		   in the header is one of these, so WordPress keeps owning its label. */
		document.querySelectorAll("a[href$='#mortgage-calculator']").forEach(function (link) {
			link.addEventListener("click", function (event) {
				event.preventDefault();
				open();
			});
		});

		panel.addEventListener("keydown", function (event) {
			if (event.key === "Escape") { event.stopPropagation(); close(); }
		});

		update();
		calc.setAttribute("data-ready", "true");
		if (window.location.hash === "#mortgage-calculator") setOpen(true);
	})();
})();
