  </main>
  <footer class="footer">Smart Rental Item Management System · DBMS Course Project</footer>

  <script>
    // UI only: remove ?ok= / ?error= from the address bar so a refresh does not show the message again,
    // and fade out success messages after a few seconds.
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
