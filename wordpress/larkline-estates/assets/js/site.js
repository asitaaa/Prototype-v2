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
	   A link under the floor plan opens a panorama you look around by dragging.
	   The dialog is native: the browser owns focus, Esc and the back gesture. */
	(function () {
		var dialog = document.getElementById("tour-dialog");
		if (!dialog) return;
		var stage = dialog.querySelector("[data-tour-stage]");
		var pano = dialog.querySelector("[data-tour-pano]");
		var nativeCommand = "commandForElement" in HTMLButtonElement.prototype;
		var open = document.querySelector("[data-tour-open]");
		var close = dialog.querySelector("[data-tour-close]");

		/* The panorama is wider than the frame, so every stop starts straight ahead. */
		function centre() {
			if (stage) stage.scrollLeft = (stage.scrollWidth - stage.clientWidth) / 2;
		}

		if (open) open.addEventListener("click", function () {
			/* Browsers without invoker commands need the dialog opened by hand. */
			if (!nativeCommand) dialog.showModal();
			window.requestAnimationFrame(centre);
		});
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

		if (pano) pano.addEventListener("load", centre);

		dialog.querySelectorAll("[data-tour-stop]").forEach(function (btn) {
			btn.addEventListener("click", function () {
				var src = btn.getAttribute("data-src");
				if (!src || !pano) return;
				dialog.querySelectorAll("[data-tour-stop]").forEach(function (b) { b.removeAttribute("data-active"); });
				btn.setAttribute("data-active", "true");
				/* srcset would keep the old candidates, so clear it before the swap. */
				pano.removeAttribute("srcset");
				pano.removeAttribute("sizes");
				pano.src = src;
				pano.alt = btn.getAttribute("data-alt") || "";
			});
		});

		/* Drag to pan, so looking around never depends on a trackpad or scrollbar. */
		if (stage) {
			var dragging = false, startX = 0, startLeft = 0;
			stage.addEventListener("pointerdown", function (e) {
				if (e.pointerType === "mouse" && e.button !== 0) return;
				dragging = true;
				startX = e.clientX;
				startLeft = stage.scrollLeft;
				stage.setAttribute("data-dragging", "true");
				stage.setPointerCapture(e.pointerId);
			});
			stage.addEventListener("pointermove", function (e) {
				if (!dragging) return;
				stage.scrollLeft = startLeft - (e.clientX - startX);
			});
			var end = function () { dragging = false; stage.removeAttribute("data-dragging"); };
			stage.addEventListener("pointerup", end);
			stage.addEventListener("pointercancel", end);
			stage.addEventListener("dragstart", function (e) { e.preventDefault(); });
		}
	})();
})();
