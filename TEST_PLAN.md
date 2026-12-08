# VELORA – Test Plan

## 1. Testing Overview

This document describes the test cases used to evaluate the functionality, security, and usability of the VELORA music streaming catalog.

Testing covers successful operations, invalid inputs, security controls, and application behaviour.

## 2. Test Cases

| ID | Feature | Test Scenario | Expected Result |
|---|---|---|---|
| TC01 | Registration | Register with valid information | Account is created successfully |
| TC02 | Registration | Register using an existing email | Registration is rejected |
| TC03 | Registration | Submit mismatched passwords | Validation message is displayed |
| TC04 | Login | Login with correct credentials | User is redirected to the correct dashboard |
| TC05 | Login | Login with incorrect password | Login is rejected |
| TC06 | Authentication | Access a protected page without logging in | User is redirected to login |
| TC07 | Song Upload | Artist uploads a valid audio file | Song is saved successfully |
| TC08 | Song Upload | Upload an invalid file type | Upload is rejected |
| TC09 | Song Management | Artist deletes one of their songs | Song is removed successfully |
| TC10 | Song Search | Search using a song title or artist name | Matching songs are displayed |
| TC11 | Song Details | Open an existing song | Correct song information is displayed |
| TC12 | Favorites | Add a song to favourites | Song appears in favourites |
| TC13 | Favorites | Add the same song twice | Duplicate favourite is prevented |
| TC14 | JSON API | Request songs from the API endpoint | Valid JSON response is returned |
| TC15 | CSRF Protection | Submit a protected request with an invalid token | Request is rejected |
| TC16 | Responsive Design | Open the website on a mobile-sized screen | Layout adjusts without horizontal overflow |
| TC17 | Create a new playlist with a valid name. | Playlist is created and appears in My Playlists. |
| TC18 | Open an existing playlist. | Correct playlist details and songs are displayed.|
| TC19 | Edit an existing playlist name. | Playlist name is updated successfully. |
| TC20 | Delete a selected playlist. | Only the selected playlist is deleted. |
| TC21 | Check songs after deleting a playlist. | Songs remain in the music library. | 

## 3. Test Results

The actual results and status of each test case should be recorded after testing.

| Test ID | Actual Result | Status |
|---|---|---|
| TC01 |Registration successful; redirected to listener dashboard. |PASS |
| TC02 | Duplicate email rejected with an appropriate error message.|PASS |
| TC03 |Mismatched passwords rejected. |PASS |
| TC04 |Login successful; dashboard displayed. |PASS |
| TC05 |Incorrect login credentials rejected. |PASS |
| TC06 |Unauthenticated access redirected to login. | PASS|
| TC07 |Valid audio file uploaded successfully. |PASS |
| TC08 |Unsupported file rejected. |PASS |
| TC09 |Selected song deleted successfully. |PASS |
| TC10 |Search by song title and artist worked. |PASS |
| TC11 |Song details displayed correctly. |PASS |
| TC12 |Song successfully added to favourites.| PASS|
| TC13 |Duplicate favourite prevented. |PASS |
| TC14 | JSON API returned successful response and song records.|PASS |
| TC15 |Invalid CSRF token rejected; account was not created.|PASS |
| TC16 |Responsive layout displayed correctly at 360px.|PASS |
| TC17 | Playlist created successfully. | PASS |
| TC18 | Playlist opened successfully. | PASS |
| TC19| Playlist name changed successfully. | PASS |
| TC20| Selected playlist deleted successfully. | PASS |
| TC21 |Songs remained available. | PASS |
**Status:** Pass / Fail / Not Tested

## 4. Testing Conclusion

Testing will help confirm that VELORA works as expected, handles invalid inputs correctly, protects user accounts, and provides a responsive experience.

Any failed test cases should be investigated and corrected before final submission.