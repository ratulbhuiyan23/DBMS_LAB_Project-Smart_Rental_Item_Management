  </main>
  <footer class="footer">Smart Rental Item Management System · DBMS Course Project</footer>

  <script>
    (function () {
      if (/[?&](ok|error)=/.test(location.search) && window.history.replaceState) {
        window.history.replaceState(null, "", location.pathname);
      }
      var ok = document.querySelector(".flash.ok");
      if (ok) setTimeout(function () { ok.classList.add("hide"); setTimeout(function () { ok.remove(); }, 450); }, 5000);
    })();
  </script>
</body>
</html>
