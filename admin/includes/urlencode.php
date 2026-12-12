<?php
if( !defined('ToplistX') ) die("Access denied");
                 
include_once('includes/header.php');
?>
<script language="JavaScript">
function urlencode() 
{
    // Encoded and signed by the server, which holds the secret key
    $.ajax({type: 'POST',
            url: 'ajax.php',
            dataType: 'json',
            data: 'r=tlxUrlEncode&urls=' + encodeURIComponent($('#urls').val()),
            success: function(data)
                     {
                         if( data.status == 'Success' )
                         {
                             $('#urls').val(data.urls);
                             alert('URL encoding is complete, and the updated URLs are now listed in the text input box');
                         }
                         else
                         {
                             alert(data.message);
                         }
                     }});
}
</script>

<div style="padding: 10px;">
    <div class="margin-bottom">
      Use this form to encode URLs for use in the u= attribute of the out.php links.  Each result
      includes its signature: put the whole line after u=, for example out.php?s=70&amp;u=<i>result</i>
    </div>
       
    <form>
        <fieldset>
          <legend>URL Encoder</legend>
          
            <div class="fieldgroup">
              <label for="value">URL(s) to Encode:</label>
              <textarea id="urls" rows="10" cols="110" wrap="off"></textarea>            
            </div>
        </fieldset>        
    
    <div class="centered margin-top">
      <button type="button" onclick="urlencode()">Encode URLs</button>
    </div>
    
    </form>
</div>

</body>
</html>
