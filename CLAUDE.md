# Working on this repository

- Never run the tests on GitHub (Actions): they cost the owner minutes. Do not add `push`, `pull_request` or `schedule` triggers to a workflow, do not start or re-run one, and do not wait for one before merging.
- Run the checks in the working environment instead, before pushing: `python3 tests/run.py --only <set>`, on MariaDB and on MySQL.
