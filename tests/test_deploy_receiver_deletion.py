#!/usr/bin/env python3
"""
Unit and Integration Tests for EcoHost deploy_receiver.py
=========================================================
Tests multi-node deletion, process supervisor cleanup, complete file purging,
disk space reclamation, idempotency, and isolation of other websites.
"""

import json
import os
import shutil
import tempfile
import unittest
from pathlib import Path

# Add project root to sys.path so cocalc.deploy_receiver can be imported
import sys
ROOT_DIR = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT_DIR))

from cocalc.deploy_receiver import (
    ProcessSupervisor,
    SiteRegistry,
    find_directories_by_site_key,
    safe_delete_path,
    get_path_size,
)
from cocalc import deploy_receiver as receiver_module


class TestDeployReceiverDeletion(unittest.TestCase):
    """Test receiver node deletion logic, file purging, and process termination."""

    def setUp(self):
        self.test_dir = Path(tempfile.mkdtemp(prefix="ecohost_test_"))
        self.state_file = self.test_dir / ".supervised_sites.json"
        self.supervisor = ProcessSupervisor(self.state_file)

    def tearDown(self):
        shutil.rmtree(self.test_dir, ignore_errors=True)

    def test_supervisor_remove_site_cleans_entries_and_persists_state(self):
        """Verify remove_site stops PID, clears self.sites, self.slug_to_uuid, and updates disk state."""
        site_uuid = "11111111-2222-3333-4444-555555555555"
        site_slug = "my-awesome-test-app"

        # Manually register site in supervisor
        with self.supervisor.lock:
            self.supervisor.sites[site_uuid] = {
                "site_uuid": site_uuid,
                "site_slug": site_slug,
                "project_type": "node",
                "port": 10005,
                "pid": None,
                "status": "running",
            }
            self.supervisor.slug_to_uuid[site_slug] = site_uuid
            self.supervisor._save_state()

        self.assertIn(site_uuid, self.supervisor.sites)
        self.assertIn(site_slug, self.supervisor.slug_to_uuid)

        # Call remove_site using slug
        result = self.supervisor.remove_site(site_slug)

        self.assertEqual(result["site_uuid"], site_uuid)
        self.assertIn(site_slug, result["slugs_removed"])
        self.assertNotIn(site_uuid, self.supervisor.sites)
        self.assertNotIn(site_slug, self.supervisor.slug_to_uuid)

        # Check persisted state on disk
        persisted = json.loads(self.state_file.read_text(encoding="utf-8"))
        self.assertNotIn(site_uuid, persisted)

    def test_supervisor_remove_site_is_idempotent(self):
        """Verify calling remove_site on non-existent identifier succeeds without error."""
        result = self.supervisor.remove_site("non-existent-site-id")
        self.assertIsInstance(result, dict)
        self.assertEqual(result["site_uuid"], "non-existent-site-id")
        self.assertEqual(result["stopped_pids"], [])

    def test_file_cleanup_and_disk_reclamation(self):
        """Verify safe_delete_path deletes files, directories, and accurately counts freed bytes."""
        site_dir = self.test_dir / "public_sites" / "test-site-uuid"
        site_dir.mkdir(parents=True, exist_ok=True)

        # Create files
        file1 = site_dir / "index.html"
        file1.write_text("<h1>EcoHost Deletion Test</h1>" * 100, encoding="utf-8")
        file2 = site_dir / "app.js"
        file2.write_text("console.log('EcoHost Node Worker');" * 200, encoding="utf-8")

        sub_dir = site_dir / "assets"
        sub_dir.mkdir(exist_ok=True)
        file3 = sub_dir / "style.css"
        file3.write_text("body { background: #000; }" * 50, encoding="utf-8")

        initial_size = get_path_size(site_dir)
        self.assertGreater(initial_size, 0)

        # Execute deletion
        freed = safe_delete_path(site_dir)

        self.assertFalse(site_dir.exists())
        self.assertEqual(freed, initial_size)

        # Calling safe_delete_path again on removed path returns 0 (idempotent)
        freed_again = safe_delete_path(site_dir)
        self.assertEqual(freed_again, 0)

    def test_preserve_other_sites_and_data(self):
        """Verify deleting one site never touches or modifies another site's directories."""
        public_dir = self.test_dir / "public_sites"
        public_dir.mkdir(parents=True, exist_ok=True)

        target_site = public_dir / "target-site-uuid"
        target_site.mkdir(exist_ok=True)
        (target_site / "target.txt").write_text("target data", encoding="utf-8")

        other_site = public_dir / "other-site-uuid"
        other_site.mkdir(exist_ok=True)
        other_file = other_site / "important_customer_data.txt"
        other_file.write_text("PRESERVED USER CONTENT", encoding="utf-8")

        # Delete target site only
        freed = safe_delete_path(target_site)
        self.assertGreater(freed, 0)

        # Target must be gone
        self.assertFalse(target_site.exists())

        # Other site must remain intact and unmodified
        self.assertTrue(other_site.exists())
        self.assertTrue(other_file.exists())
        self.assertEqual(other_file.read_text(encoding="utf-8"), "PRESERVED USER CONTENT")

    def test_multi_alias_expansion_and_directory_cleanup(self):
        """Verify that UUID generates short hex, site-{short_hex}, and cleans matching directories."""
        site_uuid = "7afb1b3f-6eef-4d93-a143-7428b9a41265"
        clean_hex = site_uuid.replace("-", "")
        short_hex = clean_hex[:8]  # "7afb1b3f"
        site_prefix_dir = f"site-{short_hex}"

        public_dir = self.test_dir / "public_sites"
        public_dir.mkdir(parents=True, exist_ok=True)

        # Create both uuid folder and fallback site-{short_hex} folder
        uuid_dir = public_dir / site_uuid
        uuid_dir.mkdir(parents=True, exist_ok=True)
        (uuid_dir / "index.html").write_text("UUID site content", encoding="utf-8")

        fallback_dir = public_dir / site_prefix_dir
        fallback_dir.mkdir(parents=True, exist_ok=True)
        (fallback_dir / "index.html").write_text("Fallback site content", encoding="utf-8")

        # Simulate identifier set building logic from _handle_delete
        all_identifiers = {site_uuid, "my-wildverse-slug"}
        for ident in list(all_identifiers):
            c_hex = ident.replace("-", "").replace("_", "")
            if len(c_hex) >= 8:
                s_hex = c_hex[:8]
                all_identifiers.add(s_hex)
                all_identifiers.add(f"site-{s_hex}")
                all_identifiers.add(f"site_{s_hex}")

        self.assertIn(site_prefix_dir, all_identifiers)
        self.assertIn(short_hex, all_identifiers)

        # Clean all matching identifier paths
        for ident in all_identifiers:
            target = public_dir / ident
            if target.exists():
                safe_delete_path(target)

        self.assertFalse(uuid_dir.exists())
        self.assertFalse(fallback_dir.exists())

    def test_site_registry_registration_unregistration_and_persistence(self):
        """Verify SiteRegistry persists deployments by site_key, UUID, and custom_domain to disk."""
        registry_file = self.test_dir / ".site_registry.json"
        registry = SiteRegistry(registry_file)

        site_key = "key-abc-123-unique"
        site_uuid = "99999999-8888-7777-6666-555555555555"
        site_slug = "client-shop"
        custom_domain = "shop.example.com"
        public_dir = "/var/www/sites/shop"

        # Register
        registry.register(
            site_key=site_key,
            site_uuid=site_uuid,
            site_slug=site_slug,
            custom_domain=custom_domain,
            public_dirs=[public_dir],
            user_dir="/var/www/user_10/shop",
            project_type="static",
            assigned_port=0,
        )

        # Lookup by key, uuid, domain
        self.assertIsNotNone(registry.get(site_key))
        self.assertIsNotNone(registry.get(site_uuid))
        self.assertIsNotNone(registry.get(custom_domain))

        # Check disk persistence
        self.assertTrue(registry_file.exists())
        saved_data = json.loads(registry_file.read_text(encoding="utf-8"))
        self.assertIn(site_key, saved_data)
        self.assertIn(custom_domain, saved_data[site_key]["custom_domains"])

        # Unregister by custom domain (simulating domain deletion)
        removed = registry.unregister(custom_domain)
        self.assertIsNotNone(removed)
        self.assertEqual(removed["site_key"], site_key)

        # Verify removal from in-memory and disk
        self.assertIsNone(registry.get(site_key))
        saved_data_after = json.loads(registry_file.read_text(encoding="utf-8"))
        self.assertNotIn(site_key, saved_data_after)

    def test_find_directories_by_site_key_with_dot_site_key_marker(self):
        """Verify scanner locates a directory named arbitrarily or with a custom domain via .site_key."""
        search_root = self.test_dir / "search_root"
        search_root.mkdir(parents=True, exist_ok=True)

        target_site_key = "ecohost-unique-secret-key-9988"
        # Directory name is completely custom (e.g. domain name, not slug or UUID)
        custom_named_dir = search_root / "my-custom-portfolio.org"
        custom_named_dir.mkdir(parents=True, exist_ok=True)
        (custom_named_dir / ".site_key").write_text(target_site_key, encoding="utf-8")
        (custom_named_dir / "index.html").write_text("<h1>Portfolio</h1>", encoding="utf-8")

        # Unrelated directory
        other_dir = search_root / "another-unrelated-site.com"
        other_dir.mkdir(parents=True, exist_ok=True)
        (other_dir / ".site_key").write_text("different-key-1111", encoding="utf-8")

        # Scan for target site key
        matches = find_directories_by_site_key(
            target_keys=[target_site_key],
            search_roots=[search_root],
            custom_domains=[]
        )

        # Matched directory should be custom_named_dir only
        self.assertEqual(len(matches), 1)
        self.assertEqual(matches[0].resolve(), custom_named_dir.resolve())

    def test_find_directories_by_site_key_with_manifest_and_custom_domain(self):
        """Verify scanner locates a directory using .ecohost_manifest.json with custom_domain."""
        search_root = self.test_dir / "search_root_manifest"
        search_root.mkdir(parents=True, exist_ok=True)

        target_site_key = "key-xyz-777"
        target_uuid = "22222222-3333-4444-5555-666666666666"
        custom_domain = "ecommerce-store.net"

        # Folder named arbitrarily
        renamed_folder = search_root / "arbitrary-renamed-folder"
        renamed_folder.mkdir(parents=True, exist_ok=True)

        manifest = {
            "site_key": target_site_key,
            "site_uuid": target_uuid,
            "site_slug": "old-slug",
            "custom_domain": custom_domain,
            "project_type": "static",
        }
        (renamed_folder / ".ecohost_manifest.json").write_text(json.dumps(manifest), encoding="utf-8")

        # Scan matching by custom domain
        matches_by_domain = find_directories_by_site_key(
            target_keys=["some-other-key"],
            search_roots=[search_root],
            custom_domains=[custom_domain]
        )
        self.assertEqual(len(matches_by_domain), 1)
        self.assertEqual(matches_by_domain[0].resolve(), renamed_folder.resolve())

        # Scan matching by site_key
        matches_by_key = find_directories_by_site_key(
            target_keys=[target_site_key],
            search_roots=[search_root],
            custom_domains=[]
        )
        self.assertEqual(len(matches_by_key), 1)
        self.assertEqual(matches_by_key[0].resolve(), renamed_folder.resolve())

    def test_decoupled_deletion_purges_custom_domain_named_folder(self):
        """End-to-end simulation: a site mapped to a custom domain is cleanly found and deleted."""
        public_dir = self.test_dir / "public_sites"
        public_dir.mkdir(parents=True, exist_ok=True)

        unique_key = "site-key-future-proof-888"
        domain_folder = public_dir / "abhix-portfolio.dev"
        domain_folder.mkdir(parents=True, exist_ok=True)
        (domain_folder / ".site_key").write_text(unique_key, encoding="utf-8")
        (domain_folder / "index.html").write_text("<h1>My Custom Domain Website</h1>", encoding="utf-8")

        # Other site in the same root
        other_folder = public_dir / "other-user-site.com"
        other_folder.mkdir(parents=True, exist_ok=True)
        (other_folder / ".site_key").write_text("other-key-999", encoding="utf-8")

        # User presses delete on master: master sends unique_key
        matched_folders = find_directories_by_site_key(
            target_keys=[unique_key],
            search_roots=[public_dir]
        )

        for folder in matched_folders:
            safe_delete_path(folder)

        # Domain folder is completely cleaned
        self.assertFalse(domain_folder.exists())
        # Other folder remains 100% untouched
        self.assertTrue(other_folder.exists())


class TestReceiverAuthFailClosed(unittest.TestCase):
    """F1/F2: _auth() must fail closed — with no secret configured, no
    token (not even an empty one) authenticates."""

    def setUp(self):
        self._orig_secret = receiver_module.SECRET_TOKEN
        self._orig_node = receiver_module.NODE_TOKEN

    def tearDown(self):
        receiver_module.SECRET_TOKEN = self._orig_secret
        receiver_module.NODE_TOKEN = self._orig_node

    def _auth_with_token(self, token):
        import types
        fake_self = types.SimpleNamespace(headers={"X-EcoHost-Token": token} if token else {})
        return receiver_module.ReceiverHandler._auth(fake_self)

    def test_auth_rejects_everything_when_no_secret_configured(self):
        receiver_module.SECRET_TOKEN = ""
        receiver_module.NODE_TOKEN = ""
        self.assertFalse(self._auth_with_token("anything"))
        self.assertFalse(self._auth_with_token(""))

    def test_auth_accepts_configured_secret(self):
        receiver_module.SECRET_TOKEN = "test-secret-123"
        receiver_module.NODE_TOKEN = ""
        self.assertTrue(self._auth_with_token("test-secret-123"))
        self.assertFalse(self._auth_with_token("wrong"))

    def test_auth_accepts_node_token(self):
        receiver_module.SECRET_TOKEN = "test-secret-123"
        receiver_module.NODE_TOKEN = "node-token-abc"
        self.assertTrue(self._auth_with_token("node-token-abc"))
        self.assertFalse(self._auth_with_token("wrong"))


if __name__ == "__main__":
    unittest.main()
